<?php

namespace App\Domain\Life;

class StoryPhotoRenderer
{
    private const string LINK_CLASS = 'flex items-center justify-center p-2 text-white hover:text-gray-200 drop-shadow-xs/90 hover:drop-shadow-sm/90';

    private const string SVG_LINK = '<svg class="svg-icon svg-icon-link" viewBox="0 0 1792 1792" width="16" height="16"><path d="M1520 1276q0-40-28-68l-208-208q-28-28-68-28-42 0-72 32 3 3 19 18.5t21.5 21.5 15 19 13 25.5 3.5 27.5q0 40-28 68t-68 28q-15 0-27.5-3.5t-25.5-13-19-15-21.5-21.5-18.5-19q-33 31-33 73 0 40 28 68l206 207q27 27 68 27 40 0 68-26l147-146q28-28 28-67zm-703-705q0-40-28-68l-206-207q-28-28-68-28-39 0-68 27l-147 146q-28 28-28 67 0 40 28 68l208 208q27 27 68 27 42 0 72-31-3-3-19-18.5t-21.5-21.5-15-19-13-25.5-3.5-27.5q0-40 28-68t68-28q15 0 27.5 3.5t25.5 13 19 15 21.5 21.5 18.5 19q33-31 33-73zm895 705q0 120-85 203l-147 146q-83 83-203 83-121 0-204-85l-206-207q-83-83-83-203 0-123 88-209l-88-88q-86 88-208 88-120 0-204-84l-208-208q-84-84-84-204t85-203l147-146q83-83 203-83 121 0 204 85l206 207q83 83 83 203 0 123-88 209l88 88q86-88 208-88 120 0 204 84l208 208q84 84 84 204z"/></svg>';

    private const string SVG_MAP_MARKER = '<svg class="svg-icon svg-icon-map-marker" viewBox="0 0 1792 1792" width="16" height="16"><path d="M1152 640q0-106-75-181t-181-75-181 75-75 181 75 181 181 75 181-75 75-181zm256 0q0 109-33 179l-364 774q-16 33-47.5 52t-67.5 19-67.5-19-46.5-52l-365-774q-33-70-33-179 0-212 150-362t362-150 362 150 150 362z"/></svg>';

    /**
     * @param  list<string>  $pics
     */
    public static function fotorama(
        string $folder,
        array $pics,
        string $localeUri,
        bool $isCrawler,
        string $escapedAlt,
        bool $hasSlugOverride,
    ): string {
        $last = count($pics) - 1;
        $out = '<div class="-mt-2 mb-6 -mx-4 sm:mx-0"><div class="max-w-[1000px] mx-auto text-center">';

        foreach ($pics as $i => $pic) {
            $pic2x = "https://life.ivacuum.org/{$folder}/{$pic}";
            $out .= '<div class="pb-[75%] relative js-shortcuts-item" id="' . $pic . '">';

            if ($isCrawler) {
                $out .= '<img src="' . $pic2x . '" alt="' . $escapedAlt . '">';
            } else {
                $pic1x = "https://life.ivacuum.org/-/1000x750/{$folder}/{$pic}";
                $rounded = ($i === 0 ? ' sm:rounded-t' : '') . ($i === $last ? ' sm:rounded-b' : '');
                $photoParam = $hasSlugOverride ? $folder : "{$folder}/{$pic}";

                $out .= '<img class="absolute left-0 w-full h-full object-cover' . $rounded
                    . '" src="' . $pic1x
                    . '" srcset="' . $pic1x . ' 1000w, ' . $pic2x . ' 2000w" alt="" loading="lazy">'
                    . '<div class="absolute top-0 right-0">'
                    . '<a class="' . self::LINK_CLASS . '" href="' . $localeUri . '/photos/map?photo=' . $photoParam . '">' . self::SVG_MAP_MARKER . '</a>'
                    . '<a class="' . self::LINK_CLASS . '" href="' . $pic2x . '">' . self::SVG_LINK . '</a>'
                    . '</div>';
            }

            $out .= '</div>';
        }

        return $out . '</div></div>';
    }

    public static function pic(
        string $folder,
        string $pic,
        string $localeUri,
        bool $isCrawler,
        string $escapedAlt,
        bool $showMapLink,
    ): string {
        $pic2x = "https://life.ivacuum.org/{$folder}/{$pic}";

        if ($isCrawler) {
            return '<div class="-mt-2 mb-6 -mx-4 sm:mx-0 js-shortcuts-item" id="' . $pic . '">'
                . '<div class="max-w-[1000px] mx-auto text-center"><div class="pb-[75%] relative">'
                . '<img src="' . $pic2x . '" alt="' . $escapedAlt . '">'
                . '</div></div></div>';
        }

        $pic1x = "https://life.ivacuum.org/-/1000x750/{$folder}/{$pic}";
        $mapLink = $showMapLink
            ? '<a class="' . self::LINK_CLASS . '" href="' . $localeUri . '/photos/map?photo=' . $folder . '/' . $pic . '">' . self::SVG_MAP_MARKER . '</a>'
            : '';

        return '<div class="-mt-2 mb-6 -mx-4 sm:mx-0 js-shortcuts-item" id="' . $pic . '">'
            . '<div class="max-w-[1000px] mx-auto text-center"><div class="pb-[75%] relative">'
            . '<img class="absolute left-0 w-full h-full object-cover sm:rounded-sm" src="' . $pic1x
            . '" srcset="' . $pic1x . ' 1000w, ' . $pic2x . ' 2000w" alt="" loading="lazy">'
            . '<div class="absolute top-0 right-0">'
            . $mapLink
            . '<a class="' . self::LINK_CLASS . '" href="' . $pic2x . '">' . self::SVG_LINK . '</a>'
            . '</div></div></div></div>';
    }
}
