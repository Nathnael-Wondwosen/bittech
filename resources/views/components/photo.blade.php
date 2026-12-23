{{--
    A photo from public/images, in the size the visitor's screen needs (public/images/sized; see photo_srcset()).
    `sizes` is the width it is shown at. For phones it is a little less than the real width on purpose:
    their screens are so dense that the browser would otherwise fetch the desktop photo.
    A tiny blurred copy shows until the photo arrives (photo_preview()).
--}}
@props(['path', 'sizes' => '(max-width: 640px) 65vw, 100vw'])

@php($srcset = photo_srcset($path))
<img src="{{ asset($path) }}" @if ($srcset) srcset="{{ $srcset }}" sizes="{{ $sizes }}" @endif {{ $attributes->merge(['alt' => '', 'decoding' => 'async', 'style' => photo_preview($path)]) }}>
