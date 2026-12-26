{{--
    A text of WEB-09 in both languages (US-069): the page's «English» button shows one of them without a reload, so the
    form keeps what was typed. Give a website key (k), or the two texts (ar, en).
--}}
@props(['k' => null, 'ar' => null, 'en' => null])
@php($arText = $ar ?? __('website.'.$k, [], 'ar'))
@php($enText = $en ?? __('website.'.$k, [], 'en'))
<span x-show="lang === 'ar'">{{ $arText }}</span><span x-show="lang === 'en'" style="display: none">{{ $enText }}</span>
