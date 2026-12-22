{{-- US-088 test page: an inner screen (not in the menu, so the header shows «→») with a form that tracks unsaved changes. --}}
<x-layouts.app title="نموذج تجريبي">
    <form class="card" data-dirty-guard onsubmit="return false">
        <div class="f"><label for="nm">الاسم</label><input id="nm" class="in" name="nm"></div>
    </form>
</x-layouts.app>