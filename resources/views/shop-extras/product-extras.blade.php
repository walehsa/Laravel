@php
    $isRussian = app()->getLocale() === 'ru';

    $characteristics = trim((string) ($product->characteristics ?? ''));

    $rows = [];

    foreach (preg_split('/\r\n|\r|\n/', $characteristics) as $line) {
        $line = trim($line);

        if ($line === '') {
            continue;
        }

        $parts = explode(':', $line, 2);

        $rows[] = count($parts) === 2
            ? ['label' => trim($parts[0]), 'value' => trim($parts[1])]
            : ['label' => null, 'value' => $line];
    }

    $youtubeUrl = trim((string) ($product->youtube_url ?? ''));

    $videoId = null;

    if (
        $youtubeUrl !== ''
        && preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $youtubeUrl, $matches)
    ) {
        $videoId = $matches[1];
    }
@endphp

@if (count($rows))
<x-shop::tabs.item
    id="characteristics-tab"
    class="container mt-15 p-0!"
    :title="$isRussian ? 'Характеристики' : 'Характеристики'"
    :is-selected="false"
>
    <div class="container mt-15 max-1180:px-5">

        <table style="width: 100%; max-width: 760px; border-collapse: collapse;">
            <tbody>
                @foreach ($rows as $row)
                    <tr style="border-bottom: 1px solid #e4e4e7;">
                        @if ($row['label'] !== null)
                            <td style="padding: 10px 16px 10px 0; width: 40%; color: #71717a; vertical-align: top;">
                                {{ $row['label'] }}
                            </td>

                            <td style="padding: 10px 0; vertical-align: top;">
                                {{ $row['value'] }}
                            </td>
                        @else
                            <td colspan="2" style="padding: 10px 0;">
                                {{ $row['value'] }}
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-shop::tabs.item>
@endif

@if ($videoId)
<x-shop::tabs.item
    id="video-tab"
    class="container mt-15 p-0!"
    :title="$isRussian ? 'Видео' : 'Відео'"
    :is-selected="false"
>
    <div class="container mt-15 max-1180:px-5">

        <div style="position: relative; width: 100%; max-width: 760px; aspect-ratio: 16 / 9;">
            <iframe
                src="https://www.youtube-nocookie.com/embed/{{ $videoId }}"
                title="{{ $product->name }}"
                loading="lazy"
                allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen"
                referrerpolicy="strict-origin-when-cross-origin"
                allowfullscreen
                style="position: absolute; inset: 0; width: 100%; height: 100%; border: 0; border-radius: 12px;"
            ></iframe>
        </div>
    </div>
</x-shop::tabs.item>
@endif
