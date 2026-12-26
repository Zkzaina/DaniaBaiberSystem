{{--
    WEB-09 · صفحة التقييم (US-069): the customer's rating through the link of N-12. Four states: the form, the thank-you
    (S-740, right after a submit), W-740 for a link already used (no form), and E-741 for a wrong link. Both languages are
    in the page; the «English» button switches them without losing what was typed.
--}}
@php($visit = $page->url('WEB-01'))
<x-layouts.site :page="$page" :toggle="true">
    @if ($state === 'invalid')
        @php($m = \App\Support\Reviews::message('', 'E-741'))
        <section class="wsec wempty">
            <p><x-site.bi :ar="$m['ar']" :en="$m['en']" /></p>
            <a class="wbtn" href="{{ $visit }}"><x-site.bi k="review.visit" /></a>
        </section>
    @elseif ($state === 'thanks')
        @php($m = \App\Support\Reviews::message('', 'S-740'))
        <section class="wsec wempty">
            <p><x-site.bi :ar="$m['ar']" :en="$m['en']" /></p>
            <a class="wbtn" href="{{ $visit }}"><x-site.bi k="review.visit" /></a>
        </section>
    @elseif ($state === 'sent')
        @php($m = \App\Support\Reviews::message('', 'W-740'))
        <section class="wsec wempty">
            <p><x-site.bi :ar="$m['ar']" :en="$m['en']" /></p>
            <a class="wbtn" href="{{ $visit }}"><x-site.bi k="review.visit" /></a>
        </section>
    @else
        @php($offline = \App\Support\Reviews::message('', 'W-901'))
        <section class="wsec review" x-data="{ online: navigator.onLine }" x-on:online.window="online = true" x-on:offline.window="online = false">
            <x-site.heading level="1"><x-site.bi k="review.heading" /></x-site.heading>

            <form method="post" action="{{ route('review.store', ['token' => $token]) }}" novalidate>
                @csrf

                <fieldset class="rfield">
                    <legend><x-site.bi k="review.stars" /> *</legend>
                    <div class="rstars">
                        @for ($i = 1; $i <= 5; $i++)
                            <label class="rstar">
                                <input type="radio" name="stars" value="{{ $i }}" @checked((string) old('stars') === (string) $i)>
                                <span aria-hidden="true">★</span><span>{{ $i }}</span>
                            </label>
                        @endfor
                    </div>
                    @if ($errors->has('stars'))
                        @php($e = \App\Support\Reviews::message('stars', $errors->first('stars')))
                        <p class="rerr" role="alert"><x-site.bi :ar="$e['ar']" :en="$e['en']" /></p>
                    @endif
                </fieldset>

                <label class="rfield">
                    <span><x-site.bi k="review.comment" /></span>
                    <textarea name="comment" rows="4" maxlength="1000">{{ old('comment') }}</textarea>
                    @if ($errors->has('comment'))
                        @php($e = \App\Support\Reviews::message('comment', $errors->first('comment')))
                        <span class="rerr" role="alert"><x-site.bi :ar="$e['ar']" :en="$e['en']" /></span>
                    @endif
                </label>

                <h2 class="rsub"><x-site.bi k="review.details" /></h2>

                <label class="rfield">
                    <span><x-site.bi k="review.name" /></span>
                    <input type="text" name="name" maxlength="100" value="{{ old('name', $prefill['name']) }}">
                    @if ($errors->has('name'))
                        @php($e = \App\Support\Reviews::message('name', $errors->first('name')))
                        <span class="rerr" role="alert"><x-site.bi :ar="$e['ar']" :en="$e['en']" /></span>
                    @endif
                </label>

                <label class="rfield">
                    <span><x-site.bi k="review.phone" /></span>
                    <input type="tel" name="phone" dir="ltr" value="{{ old('phone', $prefill['phone']) }}">
                    @if ($errors->has('phone'))
                        @php($e = \App\Support\Reviews::message('phone', $errors->first('phone')))
                        <span class="rerr" role="alert"><x-site.bi :ar="$e['ar']" :en="$e['en']" /></span>
                    @endif
                </label>

                <label class="rfield">
                    <span><x-site.bi k="review.event_type" /></span>
                    <select name="event_type_id">
                        <option value="" x-text="lang === 'en' ? @js(__('website.review.event_none', [], 'en')) : @js(__('website.review.event_none', [], 'ar'))"></option>
                        @foreach ($eventTypes as $type)
                            <option value="{{ $type->id }}" @selected((string) old('event_type_id', $prefill['event_type_id']) === (string) $type->id)
                                x-text="lang === 'en' ? @js($type->name_en ?: $type->name) : @js($type->name)">{{ $type->name }}</option>
                        @endforeach
                    </select>
                </label>

                <p class="rerr" x-show="! online" role="status" style="display: none">
                    <x-site.bi :ar="$offline['ar']" :en="$offline['en']" />
                </p>

                <button type="submit" class="wbtn" x-bind:disabled="! online"><x-site.bi k="review.submit" /></button>
            </form>
        </section>
    @endif
</x-layouts.site>
