{{-- $app = { id, name, url, description|null, icon_url|null, initials }, $i = index --}}
<a class="app" href="{{ $app['url'] }}" target="_blank" rel="noopener noreferrer" style="--i:{{ $i }}">
  <svg class="ext" aria-hidden="true"><use href="#i-ext"/></svg>
  @if (! empty($app['icon_url']))
    <span class="ic img"><img src="{{ $app['icon_url'] }}" alt="" loading="lazy" width="46" height="46"></span>
  @else
    <span class="ic" aria-hidden="true">{{ $app['initials'] }}</span>
  @endif
  <span class="nm">{{ $app['name'] }}<span class="sr"> (buka di tab baru)</span></span>
  @if (! empty($app['description']))<span class="ds">{{ $app['description'] }}</span>@endif
</a>
