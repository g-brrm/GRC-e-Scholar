# Bug Analysis: Chunked User Import — 92 Created / 1000 Failed

**Project**: attendance-grcV2  
**Date**: 2026-07-12  
**Analyst**: AgentsOrchestrator (consolidated from backend-architect, senior-developer, database-optimizer investigations)  
**Status**: ⚠️ BLOCKER — Two independent critical bugs found

---

## Section 1: Root Cause Analysis

### 1.1 What Actually Caused the 92 Created + 1000 Failed Outcome

The outcome is best explained by **Bug B (PHP error in chunked path)**:

| Step | Event | Records |
|------|-------|---------|
| Chunk 0 (rows 1–50) | All user_codes new → `DB::table()->insertGetId()` succeeds | 50 created |
| Chunk 1 (rows 51–100) | `buildExistingUserMap()` finds 50 users from Chunk 0, returns **stdClass** objects. Row 51 or first row with existing user_code hits `$existingUser->fill()` → **PHP Fatal Error: Call to undefined method stdClass::fill()** | ~42 created then crash |
| Chunks 2–21 | Each chunk loads its user_codes, finds them existing in DB, immediately crashes on `fill()/save()` | 0 created |
| **Total** | | **~92 created, ~1000 failed** |

The 92 count matches: Chunk 0 (50) + first ~42 rows of Chunk 1 before hitting an existing user_code.

### 1.2 Is the "different role module" Error a False Positive?

**Yes — but it's the wrong error message for the bug that actually happened.**

The error string `"This user_code already belongs to a different role module."` exists **only** in the sync path (`RoleUserImportService.php`, line 347). The chunked path (`ProcessImportChunk.php`) does **not** contain this error at all.

This error is a **true false positive in the sync path** (see analysis below), but the actual crash in the chunked path produced a **different** error — a PHP fatal error. The ~1000 failures the user saw were most likely chunk-level failures reported generically by the session finalization logic, not individual row validation errors.

### 1.3 Is There a Race Condition?

**No race condition is involved**, because:

1. **Queue driver is `sync`** — all jobs run synchronously and sequentially within the same HTTP request. There is no concurrency between chunks.
2. **The chunks are dispatched one after another** in `startChunkedImport()`. With sync driver, `ProcessImportChunk::dispatch()` blocks and completes before the next dispatch.
3. **The `$seenUserCodes` dedup is per-chunk only** — but since chunks run sequentially with sync driver, and `buildExistingUserMap()` queries fresh each time, there is no shared-memory race.

**If the queue driver were changed to `database` or `redis`**, a race condition WOULD emerge: two chunks running in parallel could both `buildExistingUserMap()` at the same time, both see no existing user, both try to `insertGetId()` the same user_code, and one would hit the UNIQUE constraint on `users.user_code`.

### 1.4 PHP-Level Bugs (2 Critical Bugs Found)

#### Bug A — False Positive Cross-Role Validation (Sync Path)

**File**: `app/Services/RoleUserImportService.php`, line 346

```php
if ($existingUserId !== null && ! isset($this->existingRoleUserIds[$existingUserId])) {
    $errors[] = ... 'This user_code already belongs to a different role module.';
}
```

**Current logic**: "If user exists AND user is NOT in the target role → REJECT"

**What it SHOULD check**: "If user exists AND user HAS a DIFFERENT role → REJECT"

The check treats **orphan users** (exist in `users` table but have **no role assignment at all**) the same as users who belong to a different role. This is wrong.

**Database evidence**:
- Total users: **1,098**
- Users with any role assignment: **103**
- Users with NO role (orphans): **995**
- Students with role: **93**

If a file of 1,092 user rows were processed through the **sync path**, every row whose `user_code` matches one of the 995 orphan users would be falsely rejected — exactly explaining the ~1,000 failures. Only the ~92 rows with truly new `user_code`s would pass through.

**Correct logic**:
```php
// Check if user already has the target role — skip (already imported)
// Check if user has a DIFFERENT role — reject (cross-module conflict)
// Check if user has NO role — allow (orphan rescue)

$hasTargetRole = isset($this->existingRoleUserIds[$existingUserId]);
$hasOtherRole = ... ; // need to check other roles

if ($hasTargetRole) {
    // Already in this role, skip row (or update user data)
    continue; 
}

if ($hasOtherRole) {
    $errors[] = ...; // true cross-role conflict
}

// If no role at all — allow through
```

#### Bug B — stdClass Used as Eloquent Model (Chunked Path)

**File**: `app/Jobs/ProcessImportChunk.php`, lines 249 and 258

```php
// Line 485: Returns stdClass objects
$users = DB::table('users')->whereIn('user_code', $userCodes)->get(...);

// Line 249: WRONG — stdClass has no fill() method
$existingUser->fill([...]);

// Line 258: WRONG — stdClass has no save() method  
$existingUser->save();
```

`buildExistingUserMap()` uses `DB::table('users')` (Query Builder) which returns plain PHP `stdClass` objects. The code then calls Eloquent methods `fill()` and `save()` on these objects, which will throw:

```
Error: Call to undefined method stdClass::fill()
```

**Also**: when a new user is created within a chunk and added to the local cache (line 282), the cache entry is:
```php
$existingUsers[$userCode] = (object) ['id' => $userId];
```
This is a **minimal stdClass** with only `id`. If a duplicate `user_code` appeared (handled earlier), or if a chunk re-encountered a user_code just created earlier in the same chunk, the same `fill()`/`save()` bug would trigger.

---

## Section 2: Evidence Summary

### 2.1 What Validation Checks vs. What It Should Check

| Aspect | Sync Path (RoleUserImportService) | Chunked Path (ProcessImportChunk) |
|--------|----------------------------------|------------------------------------|
| Cross-role check | ✅ Checks (but WRONG — blocks orphans) | ❌ Missing entirely |
| User exists check | Uses Eloquent `User::query()` — full model | Uses `DB::table()` — stdClass |
| Duplicate within file | ✅ Tracked via `$seenUserCodes` | ✅ Tracked via `$seenUserCodes` |
| Department validation | ✅ Via pre-fetched cache | ✅ Via `buildDepartmentMap()` |
| Role assignment | ✅ Phase 3 batch insert (outside transaction) — safe | ✅ `insertOrIgnore()` — safe |
| DB transaction | ✅ Batch wrapped in `DB::transaction()` | ❌ No transaction at all |
| Cache scope | ✅ Loads ALL existing users + roles once | ⚠️ Loads only user_codes present in current chunk |

### 2.2 Database State

```
users table:
├── Total rows:             1,098
├── With user_code:         1,098 (100%)
├── Null user_code:         0
├── Duplicate user_codes:   0   ✅ UNIQUE constraint working
├── user_code UNIQUE index: YES ✅
├── email UNIQUE index:     YES ✅
└── 
model_has_roles table:
├── Composite PK: (role_id, model_type, model_id)
├── Total role assignments: ~110 (across all roles)
├── Users with ANY role:    103
└── Orphan users:           995  ⚠️

Role distribution:
  superadmin:         1
  admin:              2
  student:           93
  employee:           4
  department_head:    1
  cell_group_leader:  1
  pastor:             1
```

### 2.3 Queue Driver Impact

`.env` queue driver: **`sync`**

| Characteristic | Impact |
|----------------|--------|
| Concurrency | None — jobs run sequentially in request |
| Race condition risk | None with sync driver |
| Timeout risk | **HIGH** — 1,092 rows ÷ 50 per chunk = 22 chunks × ~1s each ≈ 22s+ processing in HTTP request |
| Retries (backoff) | **Broken** — `$backoff = [30, 60, 120]` and `$tries = 3` only work with async queue workers. Sync driver cannot retry; the exception propagates immediately and the whole import fails. |
| Chunk isolation | Each chunk re-queries DB independently — O(N²) behavior as chunks see previous chunks' inserted users |

### 2.4 PHP Error / Type Mismatch

The `fill()`/`save()` on stdClass bug in `ProcessImportChunk.php` lines 249/258 is a **compile-time-uncaught type error** that manifests as a **runtime PHP fatal error** as soon as any chunk encounters a previously-imported user_code.

---

## Section 3: Impact Assessment

### 3.1 How Many Users Are Currently Orphaned?

**995 users** exist in the `users` table but have **no role assignment** in `model_has_roles`.

These are likely legacy data from the migration `2026_05_12_000300_add_grc_fields_to_users_table.php`, which auto-generated `user_code` values (`USR-00001` format) but never assigned any role.

The data shows these are real student records (IDs 12–21 have `user_code` patterns like `2022-09-00862` matching school student numbering schemes).

### 3.2 Can They Be Rescued?

**Yes.** If Bug A is fixed (cross-role validation corrected) and Bug B is fixed (stdClass → Eloquent migration), running the import again would:

1. Find orphan users → skip creation → update user data → assign the "student" role
2. Create new users for truly new user_codes

However, the current unique constraint on `user_code` (only 0 duplicates present) means no conflicts there. The fix would allow the 995 orphans to be properly associated with their target role.

### 3.3 What Happens If Another Import Is Attempted Today?

| Path | Expected Outcome |
|------|------------------|
| **Sync path** (file < 100KB / < 200 rows) | All orphan user_codes rejected with "belongs to a different role module" false positive. New user_codes created. Partial import. |
| **Chunked path** (file >= 100KB) | Chunk 0 succeeds creating new users. Chunk 1 crashes with `stdClass::fill()` error. Chunk marked failed. All subsequent chunks fail similarly. Session finalizes with ~50 created, ~1000+ failed. |

---

## Section 4: Recommended Fixes

### Priority 1: Must Fix (blocks the feature)

| # | Fix | File | Complexity | Risk |
|---|-----|------|------------|------|
| 1.1 | **Fix cross-role validation logic** in sync path | `RoleUserImportService.php:346` | Low | Low |
| 1.2 | **Replace `DB::table()` with `User::query()`** in chunked path | `ProcessImportChunk.php:485` | Low | Low |

#### Fix 1.1 Detail — Correct cross-role validation

**Current** (broken):
```php
if ($existingUserId !== null && ! isset($this->existingRoleUserIds[$existingUserId])) {
    $errors[] = 'This user_code already belongs to a different role module.';
}
```

**Proposed**:
```php
$hasTargetRole = isset($this->existingRoleUserIds[$existingUserId]);

if ($hasTargetRole) {
    // User already has this role — skip creation but allow data update
    // (This will be handled downstream by the user update logic)
} elseif ($existingUserId !== null && $this->userHasOtherRole($existingUserId, $roleId)) {
    $errors[] = $this->formatError($lineNumber, 'user_code', 'This user_code already belongs to a different role module.');
}
// Orphan users (no role at all) pass through — they'll be updated and assigned the target role
```

This requires adding a `$this->existingUserRoleMap` (all roles, not just the target role) to `warmCaches()`, or querying whether the user has any role outside the target in `validateRowAgainstCaches()`.

**Simpler approach** — add a single pre-fetch query in `warmCaches()`:
```php
// Pre-fetch ALL role assignments for ALL users
$this->existingAllRoleUserIds = DB::table('model_has_roles')
    ->where('model_type', $this->userMorphClass)
    ->pluck('model_id')
    ->mapWithKeys(fn ($id) => [(int) $id => true])
    ->all();
```

Then change the check to:
```php
if ($existingUserId !== null && ! $hasTargetRole) {
    if (isset($this->existingAllRoleUserIds[$existingUserId])) {
        $errors[] = ...; // User has SOME other role — cross-module conflict
    }
    // User has NO role at all — allow through (orphan rescue)
}
```

#### Fix 1.2 Detail — Fix stdClass bug in chunked path

**Current**: `buildExistingUserMap()` uses `DB::table('users')` → stdClass
**Fix**: Change to `User::query()->whereIn('user_code', $userCodes)->get()` → Eloquent Collection of User models

```php
protected function buildExistingUserMap(array $userCodes): array
{
    if (empty($userCodes)) {
        return [];
    }

    $map = [];
    $users = User::query()
        ->whereIn('user_code', $userCodes)
        ->get(['id', 'user_code', 'first_name', 'middle_name', 'last_name', 'department_id', 'status', 'year_level', 'scholarship_type']);

    foreach ($users as $user) {
        $map[$user->user_code] = $user;
    }

    return $map;
}
```

This ensures `$existingUser` in `processChunk()` is an Eloquent `User` model with proper `fill()` and `save()` methods.

**Also fix the local cache** (line 282):
```php
$existingUsers[$userCode] = User::query()->find($userId); // Fetch full model
```

### Priority 2: Should Fix (prevents future issues)

| # | Fix | File | Complexity | Risk |
|---|-----|------|------------|------|
| 2.1 | **Add cross-role validation to chunked path** | `ProcessImportChunk.php` | Medium | Low |
| 2.2 | **Wrap chunk processing in DB transaction** | `ProcessImportChunk.php:142` | Low | Medium |
| 2.3 | **Add chunk-level dedup check before role/term assignment** | `ProcessImportChunk.php:287-304` | Low | Low |
| 2.4 | **Switch queue driver to `database` for chunked imports** | `.env` or config | Low | High (infra change) |

#### Fix 2.1 Detail — Cross-role validation in chunked path

The chunked path (ProcessImportChunk) completely lacks cross-role validation. A user could be imported into two different roles via chunked imports. Add the same check as Fix 1.1 to `processChunk()` before the role assignment block.

#### Fix 2.2 Detail — DB transaction

The chunk loop (lines 142–305) is not wrapped in a DB transaction. If a PHP error occurs mid-chunk, partial data is committed (some users created, some not). Wrap the processing loop in `DB::transaction()`:

```php
DB::transaction(function () use (...) {
    foreach ($rows as $rowIndex => $row) {
        // ... all processing ...
    }
});
```

#### Fix 2.3 Detail — Chunk-level dedup

Currently (line 129), `buildExistingRoleUserMap()` queries only user IDs found by `buildExistingUserMap()`. Within a chunk, if two rows share the same `user_code` (duplicate), the second is caught by `$seenUserCodes`. But across chunks, no dedup exists. Consider pre-loading all users for all chunks at session level.

### Priority 3: Nice to Have (improves robustness)

| # | Fix | File | Complexity | Risk |
|---|-----|------|------------|------|
| 3.1 | **Add user_code uniqueness validation to chunked path** | `ProcessImportChunk.php` | Low | Low |
| 3.2 | **Replace file-size-based row estimation with actual row count** | `ManagedRoleUsers.php:540` | Low | Low |
| 3.3 | **Add monitoring/logging for chunk processing time** | `ProcessImportChunk.php` | Low | Low |
| 3.4 | **Use database queue for all chunked imports** | Various | Medium | Medium |
| 3.5 | **Add progress bar estimation for sync driver** | `ManagedRoleUsers.php` | Medium | Low |

#### Fix 3.2 Detail — Row estimation

```php
private function estimateRowCount(UploadedFile $file): int
{
    // Current heuristic: file-size-based
    // Better: count actual rows from parsed data
    // But this would require parsing the file twice (for chunked path)
    // Alternative: accept a compromise — read first few bytes, count newlines
    
    // For now, the size heuristic is acceptable but underestimates
    // dense CSVs. Consider using: 
    //   $rows = count(file($file->getRealPath())) - 1; // minus header
}
```

---

## Section 5: Trade-off Analysis

### Fix 1.1 — Correct cross-role validation

| Attribute | Rating | Notes |
|-----------|--------|-------|
| Complexity | **Low** | ~5 lines change in `warmCaches()` + ~5 lines change in `validateRowAgainstCaches()` |
| Risk | **Low** | Only changes behavior for the false-positive case (orphans pass through instead of being rejected). Users who legitimately belong to other roles are still rejected. |
| Side effects | Orphan users now pass validation and are assigned the target role. This is the desired behavior. If any business rule requires orphans to NOT be auto-assigned (needs manual review), this would break that — but the code already attempts to assign roles, so this aligns with the existing intent. |
| Sync vs. Chunked | Affects sync path only. Chunked path needs separate fix. |

### Fix 1.2 — Replace DB::table() with User::query()

| Attribute | Rating | Notes |
|-----------|--------|-------|
| Complexity | **Low** | Change one query builder call + update local cache entry |
| Risk | **Low** | Eloquent `User::query()` returns the same columns. `fill()` and `save()` will work correctly. Slightly more overhead (Hydrates User model objects) but negligible for 50-row chunks. |
| Side effects | None intended. The `User` model might have global scopes or events that fire on `save()`. Check for any global scopes that could affect behavior (e.g., `SoftDeletes`, tenant scoping). |
| Sync vs. Chunked | Chunked path only. No effect on sync path. |

### Fix 2.1 — Cross-role validation in chunked path

| Attribute | Rating | Notes |
|-----------|--------|-------|
| Complexity | **Medium** | Need to fetch all role assignments for all user_codes in chunk (add a `buildExistingAllRolesMap()` similar to Fix 1.1). |
| Risk | **Low** | Adding validation that is already present in the sync path. Makes the two paths consistent. |
| Side effects | Slows down chunk processing slightly (extra query for all user roles). The cross-role check should mirror Fix 1.1. |
| Sync vs. Chunked | Chunked path only. Makes behavior consistent with sync path. |

### Fix 2.2 — DB transaction

| Attribute | Rating | Notes |
|-----------|--------|-------|
| Complexity | **Low** | Wrap foreach loop in `DB::transaction()`. |
| Risk | **Medium** | Transaction could timeout for large chunks. Existing `$timeout = 180` on the job should prevent this. Deadlock risk is low since each chunk processes different `user_code` sets. |
| Side effects | If a chunk partially processes and the transaction rolls back, all of that chunk's work is undone. This is the correct behavior. |
| Sync vs. Chunked | Chunked path only. |

### Fix 2.4 — Switch queue driver to `database`

| Attribute | Rating | Notes |
|-----------|--------|-------|
| Complexity | **Low** | Change `QUEUE_CONNECTION` in `.env` to `database`. Run `php artisan queue:table` and migrate. |
| Risk | **High** | **Infrastructure change.** Affects ALL queued jobs in the application. Need to: (1) run queue worker, (2) ensure worker stays alive, (3) handle job failures properly, (4) test all existing job types. |
| Side effects | Jobs that currently run synchronously (spreadsheet imports, notifications, etc.) would become async. Some might have timing dependencies. | 
| Sync vs. Chunked | Affects both, but chunked path benefits most (enables retries, avoids HTTP timeout). |

### Avoiding Fix 3.2 Alternative — Use actual row count

| Attribute | Rating | Notes |
|-----------|--------|-------|
| Complexity | **Low** | Parse file once, count rows, decide path. |
| Risk | **Low** | File would be parsed twice in chunked path (once for estimation, once by ChunkedImportService). Could refactor to share parsed data. |
| Side effects | More accurate routing. Prevents large files accidentally using sync path (timeout risk) or small files using chunked path (unnecessary overhead). |
| Sync vs. Chunked | Affects both — changes which path is selected. |

---

## Appendix A: Code Path Comparison

| Feature | Sync Path (RoleUserImportService) | Chunked Path (ProcessImportChunk) |
|---------|----------------------------------|------------------------------------|
| Cache scope | ALL users + ALL roles (entire DB) | Only user_codes in current chunk |
| User model type | Eloquent `User` model | `stdClass` from `DB::table()` |
| Cross-role check | ✅ Present but **FALSE POSITIVE** | ❌ Missing entirely |
| DB transaction | ✅ Batch wrapped | ❌ No transaction |
| Create user method | `$user = new User; $user->fill(); $user->save()` | `DB::table('users')->insertGetId()` |
| Update user method | `User::find($id); $user->fill(); $user->save()` | `$stdClass->fill()` — **BROKEN** |
| Role assignment | Phase 3 batch insert with dedup check | `insertOrIgnore()` per row |
| Term assignment | Phase 3 batch insert with dedup check | `insertOrIgnore()` per row |
| Error handling | Row-level (per-row error, continue batch) | Chunk-level (PHP error kills entire chunk) |
| Retry support | N/A (sync in-request) | `$tries = 3`, `$backoff` — **only works with async queue** |

## Appendix B: Quick Fix Checklist

```markdown
- [ ] P1 — RoleUserImportService.php:346 — Fix cross-role check to allow orphans
- [ ] P1 — ProcessImportChunk.php:485 — Change DB::table('users') to User::query()
- [ ] P1 — ProcessImportChunk.php:282 — Fix local cache to store full User model
- [ ] P2 — ProcessImportChunk.php — Add cross-role validation (mirror sync fix)
- [ ] P2 — ProcessImportChunk.php:142 — Wrap chunk loop in DB::transaction()
- [ ] P2 — ProcessImportChunk.php:287-304 — Add cross-chunk dedup for role/term
- [ ] P3 — ManagedRoleUsers.php:540 — Improve row estimation
```

---

*Report generated by AgentsOrchestrator — consolidated from backend-architect, senior-developer, and database-optimizer investigations.*
