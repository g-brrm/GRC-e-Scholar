<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class UserQrCodeService
{
    private const DEFAULT_SIZE = 320;

    public function makePayload(User $user): string
    {
        $payload = [
            'type' => 'attendance_user',
            'user_code' => (string) $user->user_code,
            'user_id' => (int) $user->id,
        ];

        return json_encode($payload, JSON_UNESCAPED_SLASHES) ?: (string) $user->user_code;
    }

    public function renderSvg(string $payload, ?int $size = null): string
    {
        $qrSize = max((int) ($size ?? self::DEFAULT_SIZE), 120);

        $renderer = new ImageRenderer(
            new RendererStyle($qrSize),
            new SvgImageBackEnd
        );

        $writer = new Writer($renderer);
        $svg = $writer->writeString(trim($payload));

        return (string) preg_replace('/<\?xml[^>]+\?>\s*/', '', $svg);
    }

    public function svgForUser(User $user, ?int $size = null): string
    {
        return $this->renderSvg($this->makePayload($user), $size);
    }
}
