@php
    $trail = \App\Support\CategoryTiles::trail($category);

    $tiles = \App\Support\CategoryTiles::children($category);
@endphp

<div class="container mt-6 px-15 max-lg:px-8 max-md:px-4">
    <nav aria-label="breadcrumb" style="display:flex;flex-wrap:wrap;align-items:center;gap:6px 10px;font-size:14px;color:#71717a">
        <a href="{{ url('/') }}" style="color:#71717a">Головна</a>

        @foreach ($trail as $step)
            <span>›</span>

            <a href="{{ url($step['slug']) }}" style="color:#71717a">{{ $step['name'] }}</a>
        @endforeach

        <span>›</span>

        <span style="color:#a1a1aa">{{ $category->name }}</span>
    </nav>

    <h1 style="font-size:32px;font-weight:700;margin:16px 0 20px;color:#18181b" class="max-md:text-2xl">{{ $category->name }}</h1>

    @if ($tiles)
        <div class="aqb-tiles" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:20px;margin-bottom:24px">
            @foreach ($tiles as $tile)
                <a href="{{ url($tile['slug']) }}" style="display:block;text-align:center;color:#18181b;text-decoration:none">
                    <div style="background:#f4f4f5;aspect-ratio:1/1;display:flex;align-items:center;justify-content:center;overflow:hidden;border-radius:4px">
                        @if ($tile['image'])
                            <img src="{{ $tile['image'] }}" alt="{{ $tile['name'] }}" loading="lazy" style="max-width:100%;max-height:100%;object-fit:contain;mix-blend-mode:multiply">
                        @endif
                    </div>

                    <div style="margin-top:10px;font-size:15px;line-height:1.3">{{ $tile['name'] }}</div>
                </a>
            @endforeach
        </div>
    @endif
</div>
