(function () {
	'use strict';
	document.addEventListener('click', function (event) {
		var button = event.target.closest('.mds-frontstage-player__load');
		if (!button) { return; }
		var player = button.closest('.mds-frontstage-player');
		var url = player && player.getAttribute('data-rest-url');
		if (!url) { return; }
		button.disabled = true;
		fetch(url, { credentials: 'same-origin' }).then(function (response) {
			return response.json();
		}).then(function (manifest) {
			var track = manifest && manifest.tracks && manifest.tracks[0];
			var source = manifest && (manifest.preview_url || (track && (track.streamUrl || track.preview_url)));
			if (!source) { button.textContent = 'Audio preview unavailable.'; return; }
			var audio = document.createElement('audio');
			audio.className = 'mds-frontstage-player__audio';
			audio.controls = true;
			audio.preload = 'metadata';
			audio.src = source;
			button.replaceWith(audio);
			audio.play().catch(function () {});
		}).catch(function () {
			button.disabled = false;
		});
	});
}());
