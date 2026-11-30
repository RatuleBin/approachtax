/* Adds a "Key takeaway" button to the editor: wraps the selected text in [takeaway]...[/takeaway]. */
(function () {
	tinymce.PluginManager.add('tn_takeaway', function (editor) {
		editor.addButton('tn_takeaway', {
			text: 'Key takeaway',
			icon: false,
			tooltip: 'Add a highlighted callout box',
			onclick: function () {
				var sel = editor.selection.getContent({ format: 'text' }) || 'Write the most important point here.';
				editor.insertContent('<p>[takeaway]' + sel + '[/takeaway]</p>');
			}
		});
	});
})();
