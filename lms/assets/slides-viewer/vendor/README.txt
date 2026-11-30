pptx-preview 1.0.7 (https://www.npmjs.com/package/pptx-preview), distributed on npm under the ISC licence
(free for personal and commercial use). File: pptx-preview.umd.js

One local change: when a chart has no title, the library shows the Chinese placeholder text for "Chart title".
That fallback was replaced by an empty string (search the file for: ||"" right after parseChartTitle).

Second local change (1.5.1): one element that fails to draw no longer blanks the whole slide. In HtmlRender, _renderNode
now wraps _renderNodeRaw in try/catch, and renderSlide attaches the slide first and draws background / master / layout /
slide each inside try/catch (search the file for: _renderNodeRaw and "slide part skipped").

Third local change (1.5.2): pictures inside groups (Canva / Google Slides exports) were drawn at the wrong size or not at all.
A child whose x offset was 0 made the library read its EMU sizes as twips (/20) instead of points (/12700); and a group
whose child space is 0 x 0 scaled its children to nothing. Both fixed (search the file for: "point"===$n(parseInt(l["a:off"].attrs.y)) ).
