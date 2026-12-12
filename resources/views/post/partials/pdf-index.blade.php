{{-- Índice del PDF: se llama a sí mismo para los hijos (## → ###### de MarkdownService::extract).
     Cada entrada enlaza con el id que PdfAnchorExtension pone en su título --}}
@foreach ($nodes as $node)
    @php($level = min(substr_count($node['id'], '.'), 4))
    <div class="index-item index-level-{{ $level }}">
        <a href="#{{ \App\Services\Markdown\PdfAnchorExtension::PREFIX . $node['id'] }}">
            {{-- Si el autor ya numeró el título ("1.2 Citas"), no se repite --}}
            @unless (preg_match('/^\d+[.)\d]*\s/', $node['title']))<span class="index-number">{{ $node['id'] }}</span>@endunless
            {{ $node['title'] }}
        </a>
    </div>
    @if (!empty($node['children']))
        @include('post.partials.pdf-index', ['nodes' => $node['children']])
    @endif
@endforeach
