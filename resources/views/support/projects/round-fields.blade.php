<form method="POST" action="{{ route('admin.projects.rounds.update',$round->id) }}" class="flex flex-wrap gap-3 border-b pb-4">
@csrf @method('PUT')<input name="name" value="{{ $round->name }}" required class="border p-3 rounded-xl">
<input name="opens_at" type="datetime-local" value="{{ $round->opens_at ? \Carbon\Carbon::parse($round->opens_at)->format('Y-m-d\TH:i') : '' }}" class="border p-3 rounded-xl"><input name="closes_at" type="datetime-local" value="{{ $round->closes_at ? \Carbon\Carbon::parse($round->closes_at)->format('Y-m-d\TH:i') : '' }}" class="border p-3 rounded-xl">
<label><input name="is_active" type="checkbox" value="1" @checked($round->is_active)> {{ __('مفعل') }}</label><button class="border p-3 rounded-xl">{{ __('حفظ') }}</button>
</form>
