<?php

namespace App\Support;

final class EcommerceProductPresentation
{
    public static function storefrontProductUrl(?string $slug): ?string
    {
        $slug = trim((string) $slug);
        if ($slug === '') {
            return null;
        }

        $base = rtrim((string) config('enox.shop_base_url', 'https://enorsia.com'), '/');

        return $base.'/style/'.$slug;
    }

    public static function imageUrl(?string $image, int $width = 160): ?string
    {
        $image = trim((string) $image);
        if ($image === '') {
            return null;
        }

        $base = rtrim((string) config('cloudflare.image_base_url'), '/');

        return "{$base}/{$image}/w={$width}";
    }

    public static function imageUrlFull(?string $image): ?string
    {
        $url = self::imageUrl($image);

        if ($url === null) {
            return null;
        }

        return preg_replace('#/w=\d+$#', '/public', $url) ?: $url;
    }
}
