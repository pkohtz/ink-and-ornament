=== Ink & Ornament ===
Version: 1.6.0
Requires at least: 6.0
Requires PHP: 7.4
License: GPL-2.0-or-later (theme); SIL OFL 1.1 (bundled fonts)

An antique personal journal with a long, carefully typeset masthead and featured images
shown as book covers or full-column photographs.

INSTALL OR UPDATE
1. In WordPress, open Appearance > Themes > Add New > Upload Theme.
2. Choose ink-and-ornament.zip and install. If already installed, choose
   Replace current with uploaded, then activate if needed.
3. Your existing posts, pages, site title, and tagline are used automatically.
4. For a blog front page, choose Settings > Reading > Your latest posts.

MASTHEAD
Under Settings > General, set your Site Title to:
Whatever The Opposite of a Chinese Finger Trap Is

This title is typeset in four lines:
Whatever
the Opposite of
a Chinese Finger Trap
Is

The first line is uppercase and spread across the width of the widest line.
The middle lines and small final line use the selected C / B / C / C styles.
Spacing incorporates the final requested adjustments: the second line is
closer to the third, and Whatever is nudged down slightly. The whole masthead
scales down on phones. Other site titles keep a flexible centered masthead.
Change or clear your Tagline under Settings > General.

PHOTOGRAPHS AND POST ORDER
Set a post's Featured Image in the WordPress post editor. Entries display:
featured image, date, title, and body (or excerpt). The featured image
sits at the very top of each entry, on the blog page and on single posts. The image has exactly the
same width as the reading text, preserving the uploaded image's proportions.
This layout is used on the blog, individual posts, and archive/search lists.
Posts without a featured image show date, title, and body without a blank
image space. Password-protected images remain hidden until access is granted.

The theme uses WordPress's existing large image size and no longer requests
an additional square thumbnail on upload. Previously uploaded image files
are not changed or deleted. Images are shown in color by default; black-and-white
display can be switched on in the Customizer. Original uploads are never altered.
Images within the body of your post retain their original presentation.

RANDOM JOURNAL HEADING
Appearance > Journal Lines lets you edit the possible headings that appear
above the latest post. Enter one possible heading per line and click Save
lines. Add or delete lines freely; blank lines are ignored. An empty list
displays The journal. Every line is displayed as plain text, not HTML.

The bundled journal-lines.txt supplies the starting list. After activation
or the first dashboard visit, a writable copy is saved in your WordPress
uploads folder at ink-and-ornament/journal-lines.txt. That file survives theme
updates. You can also edit that file directly through your hosting file
manager. To deploy custom defaults, edit journal-lines.txt before installing.

The journal chooses a random heading on each page opening. A local script
reads the text file without caching so it also works on cached blog pages.
Selections can repeat. If JavaScript is unavailable or the file cannot be
loaded, the server-selected heading remains visible. Theme updates may
require refreshing your host page cache, just like other theme changes.

SIDEBAR WIDGETS
Appearance > Widgets > Journal Sidebar is your editable sidebar. You can
also use the Customizer's Widgets section. Add, remove, and reorder widgets.
Until you add a widget, the original margin note, archive, and search remain.
Once you add widgets, your chosen widgets replace that default sidebar.

Use Paragraph blocks for simple text, Image blocks for uploaded images,
and Archives or Search blocks if you want to keep those functions. Standard
WordPress widgets, including legacy Text and Image widgets, are supported.
No extra plugin is required for the basic widgets.

Currently Reading is a dedicated widget supplied with the theme. In the
block widget editor, insert Legacy Widget and choose Currently Reading,
or search for Currently Reading in the inserter. Set the book title, author,
optional reading note, optional book link, and optional cover. Choose cover
opens your normal WordPress Media Library. Save/Update the sidebar to publish
changes. There is no lookup service, Goodreads embed, or external book API.
Images and covers follow the theme's black-and-white featured-image setting.
On phones the widgets move below the entries, in the same order.

The Calendar widget (block or legacy) is styled to match the sidebar.
Days that have an entry are shown in bold and underlined, and link to
that day's entries. Today's date has a fine outline.

BOOK LIST
The dashboard has a Books menu. Each book has a title, author, number in
the list, status (Not yet read, Currently reading, Read), optional started
and finished dates, and an optional cover (the book's Featured image).
Marking a book Currently reading or Read fills in today's date if empty.

Change a status three ways: hover a book in Books > All books and click
Mark: Reading or Mark: Read; tick several books and use the Bulk actions
menu; or open the book and choose a status. The links above the list
filter by status, and the search box matches titles and authors.

Books > Import list adds many books at once from a CSV file or pasted
lines (number, title, author, optional status). A preview comes first.
Books already in the list are skipped, so importing twice does no harm.
Long lists are imported in parts of 150, one after another.

Link an entry to a book from either side: in the post editor's "Books in
this entry" box, or in the book's "Entries about this book" box. Linked
books are named at the foot of the entry.

To show the list on the site, create a page, choose the Book list
template (Page > Template), publish it and add it to your menu. The page's
own text appears above a tally and the full numbered list, with each
book's status and links to its entries. Readers can filter to Currently
reading, Read, or Not yet read.

In the Currently Reading widget, tick "Show the books marked Currently
reading under Books" to show those books (cover, title, author) instead
of a typed one. Each links to its latest entry.

Books are stored in the WordPress database, not in the theme, so theme
updates keep them. They are hidden (not deleted) if you switch themes.

OPTIONAL SETTINGS
Appearance > Customize > Ink & Ornament:
- Every entry in full on the blog page (default), newest in full with older
  excerpts, or all excerpts. Archives and search results use excerpts.
- Posts per blog page (default 10). Readers page through Newer/Older entries.
- Paper and ink: Library (soft ivory, deep green accents; default), Original
  (white), or Vellum (warm cream, oxblood accents).
- Featured images: a centered book cover with a soft shadow (default), or
  full column width for landscape photographs.
- Large initial letter at the start of each entry (default on).
- Black-and-white featured images (default off since 1.5).
- Masthead top line, left and right. Leave both empty to hide it.
- Four-line title spacing: optically spaced (default) or the original
  spacing. Optical spacing measures each line by its main letter body,
  counts ascenders and descenders by how often they occur, and gives the
  large italic line more room than the small lines, as display compositors
  did by eye. It is tuned to Cormorant Garamond and this four-line title.
Appearance > Menus: assign a menu to Masthead navigation. Without one,
the theme shows Latest entries and your published top-level pages.
Settings > Discussion: use your normal WordPress comment preferences.

TYPOGRAPHY AND LAYOUT
Cormorant Garamond supplies the masthead and headlines; Libre Baskerville
supplies the reading text. Five WOFF2 files are bundled locally, so no font
service is contacted by your visitors. The editor uses the same typefaces.
Ivory paper (or the chosen palette), fine rules, generous margins, and a reading column up to 560
pixels. The modest archive moves below the entries on smaller screens.
All decorative clubs, spades, stars, and other icons have been removed.

PRIVACY AND DEPENDENCIES
No required plugins or parent theme. No analytics, tracking pixels, social
sharing controls, CDNs, remote avatars, external font services, or theme
cookies. Comments have no Gravatar images or save-my-details cookie checkbox.
Since 1.5 the theme also removes the WordPress version tag, oEmbed discovery
links, RSD/WLW/shortlink tags and the X-Pingback header, and asks browsers to
send only your site's domain, never full page addresses, to sites you link to.
The blog page loads a small local script that reads the public heading file
from the same site. It sends no credentials and stores nothing on the reader's
device. WordPress's local comment-reply script loads only when threaded
replies are enabled on an individual entry with comments open.
Since 1.5.5 your server (never a visitor's browser) reads the theme's
style.css from GitHub about twice a day to see whether a newer version exists.
The request carries no site details beyond a generic User-Agent.

Existing plugins, hosting services, embedded videos, and post content can
still make external requests or collect data. The theme does not change
those settings or remove your content. WordPress login/session cookies and
the handling of submitted comments belong to WordPress itself.

LICENSES AND PREVIEW
Theme code and styles: GNU GPL v2 or later; see LICENSE.txt.
Cormorant Garamond and Libre Baskerville: SIL Open Font License 1.1;
see the license files under assets/fonts. Fonts are distributed unmodified.
The screenshot uses fictional sample text, a sample book cover drawn for
the theme, and sample widget and calendar content. None of it is installed
into your blog.

CHANGES IN 1.6.0
- Books: a list of books with statuses, an importer, links between books
  and entries, a Book list page template, and a Currently Reading widget
  option that follows the list. See BOOK LIST.

CHANGES IN 1.5.5
- Theme updates: when the main branch of github.com/pkohtz/ink-and-ornament
  has a higher Version in style.css, a normal Update button appears under
  Dashboard > Updates. To ship a change: raise the Version and push to main.
  No plugin needed.

CHANGES IN 1.5.4
- Original palette: fixed button and skip-link text that could disappear.
- Sidebar calendar: days with entries are now underlined.
- Settings fallbacks now match the defaults (Library palette, cover images).
- Theme author set to Phil; screenshot updated to the current default look.

No posts or site settings are deleted when switching themes.
