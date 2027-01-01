"""Replace the hard-coded news cards on pages/news.blade.php with a DB-driven loop."""
import re
import pathlib

p = pathlib.Path("laravel/resources/views/pages/news.blade.php")
s = p.read_text(encoding="utf-8")

start = s.index('<div class="news-grid"')
end_marker = "</article></div>"
end = s.index(end_marker, start) + len(end_marker)

loop = '''<div class="news-grid" style="grid-template-columns:repeat(3,1fr)">
      @foreach ($news as $n)
      <article class="news-card reveal">
        <div class="n-img">
          @if (! empty($n['img']))
          <img src="{{ $n['img']['src'] }}" srcset="{{ $n['img']['srcset'] }}" sizes="(max-width: 620px) 100vw, (max-width: 1000px) 50vw, 32vw" alt="{{ $n['title'] }}" loading="lazy" decoding="async" width="{{ $n['img']['w'] }}" height="{{ $n['img']['h'] }}">
          @else
          <x-media slug="hospital" sizes="(max-width: 620px) 100vw, (max-width: 1000px) 50vw, 32vw" alt="{{ $n['title'] }}" loading="lazy" decoding="async" />
          @endif
        </div>
        <div class="n-body">
          <span class="n-meta">{{ $n['tag'] }}</span>
          <h3>{{ $n['title'] }}</h3>
          <p>{{ $n['text'] }}</p>
          <a class="link-arrow" href="about.html#milestones">Read the story <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg></a>
        </div>
      </article>
      @endforeach
    </div>'''

s = s[:start] + loop + s[end:]
p.write_text(s, encoding="utf-8")
print("patched news page:", len(loop), "chars")
