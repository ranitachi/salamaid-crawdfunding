<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Merender deskripsi kampanye menjadi HTML aman.
 *
 * Seluruh teks pengguna tetap di-escape penuh dengan e(), sehingga tidak ada
 * celah XSS. Hanya token gambar internal dengan pola:
 *   ![Keterangan opsional](/storage/campaigns/nama-file.jpg)
 * yang diubah menjadi elemen <figure><img></figure>.
 */
class CampaignDescriptionRenderer
{
    private const IMAGE_TOKEN_PATTERN = '/!\[([^\]]*)\]\((\/storage\/campaigns\/[A-Za-z0-9._-]+\.(?:jpg|jpeg|png|webp))\)/';

    public static function toHtml(?string $description): HtmlString
    {
        $text = (string) ($description ?? '');
        if (trim($text) === '') {
            return new HtmlString('—');
        }

        $placeholders = [];
        $tokenized = (string) preg_replace_callback(
            self::IMAGE_TOKEN_PATTERN,
            static function (array $matches) use (&$placeholders): string {
                $alt = trim($matches[1]);
                $url = $matches[2];
                $key = '%%SALAMAID_STORY_IMG_'.count($placeholders).'%%';

                $safeAlt = e($alt !== '' ? $alt : 'Dokumentasi program');
                $safeUrl = e($url);
                $caption = $alt !== '' ? '<figcaption>'.$safeAlt.'</figcaption>' : '';

                $placeholders[$key] = '<figure class="phd-story-img"><img src="'.$safeUrl.'" alt="'.$safeAlt.'" loading="lazy" decoding="async">'.$caption.'</figure>';

                return "\n".$key."\n";
            },
            $text,
        );

        $escaped = nl2br(e($tokenized));

        if ($placeholders !== []) {
            $escaped = str_replace(array_keys($placeholders), array_values($placeholders), $escaped);
        }

        return new HtmlString($escaped);
    }
}
