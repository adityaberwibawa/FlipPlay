<script lang="ts">
	import type { Media } from '#lib/types';

	let { media }: { media: Media } = $props();
</script>

<a class="media-card" href={`/media/${media.id}`}>
	<div class="media-cover">
		{#if media.cover_url}
			<img
				src={media.cover_url}
				alt={`Cover ${media.title}`}
				width="800"
				height="500"
				loading="lazy"
				decoding="async"
			/>
		{:else}
			<div class="media-cover-empty">{media.type_label}</div>
		{/if}
		<div class="absolute left-3 top-3 flex flex-wrap gap-2">
			<span class="tag">{media.type_label}</span>
			<span class={media.is_premium ? 'tag tag-premium' : 'tag tag-solid'}>
				{media.access_label}
			</span>
		</div>
	</div>
	<div class="flex flex-1 flex-col gap-2 p-6">
		<div class="flex items-start justify-between gap-3">
			<h2 class="media-title">{media.title}</h2>
			<span class="media-meta shrink-0">{media.year}</span>
		</div>
		<p class="type-label text-muted-foreground">{media.genre}</p>
		<p class="line-clamp-3 text-sm leading-relaxed text-muted-foreground">{media.synopsis}</p>
		{#if media.creator}
			<p class="mt-auto pt-2 text-xs text-muted-foreground">
				oleh <span class="text-paper">{media.creator.name}</span>
			</p>
		{/if}
	</div>
</a>
