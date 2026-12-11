<label>Title<input class="inp" name="title" required maxlength="190" value="{{ old('title',$l->title ?? '') }}"></label>
<div class="toolbar"><label>Order<input class="inp" type="number" name="position" min="1" required value="{{ $l->position ?? $next ?? 1 }}"></label><label>Minutes (optional)<input class="inp" type="number" name="minutes" min="1" value="{{ $l->minutes ?? '' }}"></label></div>
<label>Lesson text (Markdown)<textarea class="inp area" style="min-height:260px" name="body" required>{{ old('body',$l->body ?? '') }}</textarea></label>
<label class="check"><input type="checkbox" name="is_published" value="1" @checked($l?->is_published)> Published (visible to enrolled learners)</label>
