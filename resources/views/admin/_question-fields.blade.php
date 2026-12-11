<label>Question<textarea class="inp area" name="prompt" required>{{ $q->prompt ?? '' }}</textarea></label>
<label>Answer options, one per line<textarea class="inp area" name="options" required>{{ $q ? implode("\n",$q->options) : '' }}</textarea></label>
<div class="toolbar"><label>Correct option line number(s), for example 2 or 1,3<input class="inp" name="correct" required value="{{ $q ? implode(',',array_map(fn($i)=>$i+1,$q->correct)) : '' }}"></label><label>Order<input class="inp" type="number" name="position" min="1" required value="{{ $q->position ?? $next ?? 1 }}"></label></div>
<label>Explanation shown after an attempt (optional)<textarea class="inp area" name="explanation">{{ $q->explanation ?? '' }}</textarea></label>
<label class="check"><input type="checkbox" name="is_published" value="1" @checked($q?->is_published)> Published</label>
