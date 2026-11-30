@php $nonce = request()->attributes->get('csp_nonce'); @endphp
@if(isset($jsonLd) && is_array($jsonLd))
@foreach($jsonLd as $schema)
<script type="application/ld+json" @if($nonce) nonce="{{ $nonce }}" @endif>{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}</script>
@endforeach
@endif
