=== Newsagent Alt Text ===
Contributors: newsagent
Tags: alt text, accessibility, media, images, seo
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.10.9
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Newsagent Alt Text suggests alt text for images that lack it so screen reader users can hear a description. It uses WordPress image titles, not AI.

== Description ==

Newsagent Alt Text suggests alt text for images that lack it so screen reader users can hear a description. It uses WordPress image titles, not AI. Alt text (a picture description) is a short sentence about what is in the picture; a browser also shows it when the picture does not open. The plugin finds pictures without a description. If the title of a picture says what is in it, the plugin makes a description out of it: `red-bicycle` becomes "Red bicycle". It does not see the picture itself. If the title is no use, a field to type or dictate in stands open in the card of the picture. How many pictures are left for you to describe depends on the titles of your images; the first screen says the number. There are many such plugins; here is what is different about this one:

* **Made for people who do not read English.** The whole plugin speaks your language: 16 languages are in the box (English and 15 translations), Arabic (right to left) and Hindi included. Every screen and every message of the plugin is translated.
* **It never touches a text a person wrote.** If an image already has alt text, the plugin skips it: on upload, in bulk, and when you click the button. By itself it only fills an empty field; another text gets there only when you write it. Text you type while the plugin is working is kept, also when the plugin describes that very picture meanwhile.
* **Old articles too.** WordPress copies a description into an article only once, when you put the picture in. A picture described later stays without one there. The plugin fills that empty place with the description from your Media Library while the page is shown. The text of the article does not change, and a description written in the article itself stays.
* **No AI, no API key, no account, no sign-up.** The text is made from the image title, on your own server. The plugin makes no requests to any other server.
* **The button only suggests.** When you click "Make a description from the picture name", the plugin fills the empty field with a suggestion. Click Update to save it.

Newsagent Alt Text takes the image title that WordPress already has and turns it into a readable description. WordPress usually makes that title from the file name when you upload the image, but a photo can carry its own title inside the file, and then WordPress uses that one. If you change the title in the Media Library, the proposal follows the changed title.

= What it does =

* Adds a button **Make a description from the picture name** under the alt text field on the Edit Media screen.
* Adds the page **Alt Text: picture descriptions** to the menu Media: a list of the images that have no alt text, with a proposal for each one whose title is of use. Tick "It fits" at a description, or tick all pictures at once, and press the button under the list. It says how many you have ticked, for example **Add descriptions to 3 pictures**. The plugin processes images in small batches to reduce the load on shared hosting. Nothing is ticked beforehand, and only the ticked pictures get a description. Before a work with many pictures, about 450 or more, the screen says about how long it takes. At the end the screen says how many were added, and if some were not, how many and why; if your site stops answering in the middle, it says that. When a description is only the title of an article, the screen says so. Cards at the top say how many pictures have a name the plugin understood, and how many you describe yourself. For those there is no proposal: the field, the microphone and the button "Save the description" stand open at once. If no picture has a usable title, the page begins with them.
* The tab **All descriptions** shows every picture that has a description, whoever wrote it, with one search (an author sees only their own uploads). Beside each one you see who wrote it: "you" (you saved it on the pages of this plugin), "a person" with the name of another user who saved it there, or the plugin, from the name of the picture. For a text written elsewhere, for example on the Edit Media screen, it says "a person or another plugin". If artificial intelligence of another Newsagent plugin wrote it before, you see that too. You change a description, remove one or many, bring them back. In the full list the button that ticks all does not tick what a person or another plugin wrote (under "Yours", where those texts stand, it does); it ticks the descriptions made from names and those of the artificial intelligence of another Newsagent plugin, and a description somebody has changed since you ticked it stays.
* Optionally fills in alt text automatically for newly uploaded images (off by default). An image you upload into an article you are writing gets it when you publish, schedule or update the article: only then is the headline known. A title that is only the headline of that article is not used by itself, and neither is a title with a number that may count a series (a model name of one or two Latin capital letters and a number, like A4 or FH16, is not one): such an image waits in the list. A number that stands beside the name of a program or a machine code is left out together with it and does not count.
* Turns a title like `red-bicycle` into `Red bicycle`, not `Red-bicycle`.
* Skips titles that say nothing about the picture, like `IMG_2345`, `DSC0001`, `Screenshot 1` or a code like `cover-214-sa357-v2`. For those it asks you to describe the image yourself, because a made-up text would be worse than none.
* Skips titles in other letters than your site: `cikl-oblozhka` on a Ukrainian site, or a Russian title on an English one. The language of the site decides; if that is written in Latin letters but most of your newest articles have titles in other letters (at least five of them), those letters count. A brand name in Latin letters with a capital letter, like Samsung, is fine beside words in your letters.
* Skips titles that several images share when at most the number differs: `red-ring-1`, `red-ring-2`, `red-ring-3`. Such a title does not say what is in this very image. On upload the plugin knows only the images that are already there, so the first of them can get its title as a description.
* Keeps in your database a short list, at most 50 lines, of its latest work with descriptions.

= What it does not do =

**It does not look at the image.** There is no image recognition here and no service to sign up for: the text comes from the image title. The plugin turns `harbour-at-dawn` into "Harbour at dawn". Check that it describes what matters in the image. An image with the title `IMG_4021` gives you nothing, and the plugin says so. The title usually comes from the file name, so `harbour-at-dawn.jpg` is usually titled `harbour-at-dawn`; but if a photo carries its own title inside the file, that title is what counts.

= Good alt text is still your job =

This plugin gets you from "nothing" to "something reasonable" across a media library that has hundreds of images. For the pictures that carry meaning in an article, write the alt text yourself - a description of what matters in the image beats a tidied-up title every time.

= Languages =

English, plus 15 translations that come inside the plugin: Arabic, Chinese (Simplified), French, German, Hebrew, Hindi, Indonesian, Italian, Japanese, Korean, Polish, Portuguese, Russian, Spanish and Ukrainian. At the start the plugin follows the language WordPress uses on the screen you are looking at. An administrator can choose another one in the settings of the plugin, each for their own screens; it holds in every Newsagent plugin that has this choice. A small globe in the corner, for everyone who opens the pages of the plugin, changes to English or to the language of WordPress with one press.

= Privacy =

The plugin generates alt text locally. It makes no requests to other servers, uploads no images to other services, needs no API key and sets no cookies. If you use dictation or click "Write to the developer", your browser can send data outside your site, as described below. In your own database the plugin keeps three settings, small marks about its messages, a short list, at most 50 lines, of its latest work with descriptions, beside each picture the description it added or the one you removed (so that they can be removed or brought back) and who wrote a description in the plugin (a person or artificial intelligence), the language you chose for the plugin, a mark beside a new picture that waits until its article is published, and a short note that is used for two minutes after a description is put into an empty place; WordPress deletes it later in its daily cleaning.

= The button "Write to the developer" =

Every screen of the plugin has this button at its title. Some error messages have it too. It is an ordinary link: nothing happens until you press it. Then a page of our site, newsagentwp.com, opens in a new tab, and there you decide yourself what to write and whether to send it. The address of that page carries three things: the name of this plugin, its version and the language of your screen. The address of your site, keys and e-mail addresses are not in it. Our privacy policy: https://newsagentwp.com/privacy-policy/

= Dictation =

A field where you type words on the pages of this plugin has a microphone and a bin. The microphone works only after you press it and uses the speech recognition of your own browser. The browser may send the sound to its maker or to a service the maker has chosen; Chrome, for example, sends it to Google ([terms of Google](https://policies.google.com/terms), [privacy of Google](https://policies.google.com/privacy), [privacy in Chrome](https://www.google.com/chrome/privacy/)). The sound does not go to us and does not go through your site. In a browser that cannot do it, there is no microphone, and the field says so; on Windows and on a Mac it also says how to dictate with the computer itself. What you dictated can be corrected by hand at any moment, and a cleared text can be brought back. Your browser keeps unsaved text in this tab. Reloading the page preserves it: if you had opened the field yourself, open it again, and the text is there. Closing the tab clears it, unless your browser brings the closed tab back. Nothing is saved on your site until you press the button that saves.

= Pictures on this page =

Banner and icon are AI-generated.

== Installation ==

1. On the screen Plugins, add a new plugin: find Newsagent Alt Text in the search, or upload its ZIP file.
2. Activate the plugin.
3. In Media → Library, click the image title in list view, or select the image in grid view and click "Edit more details". The button **Make a description from the picture name** sits under the alt text field.
4. Or open Media → Alt Text: picture descriptions to see the images without alt text that you may change. Tick the proposals that fit and add them together; the other images you describe there yourself.
5. Optional: Settings → Alt Text: settings, to turn on filling alt text automatically on upload.

== Frequently Asked Questions ==

= Does it use AI to describe the picture? =

No. It builds the text from the image title. There is no API key because there is no service behind it.

= Will it overwrite the alt text I wrote by hand? =

No. Images that already have alt text are skipped on upload and in Media → Alt Text: picture descriptions, and the button on the Edit Media screen refuses to work when the field already has text. If you type into the field while the button is working, your text stays and nothing is filled in. If you save your own text at the very same moment as a fill on upload or in bulk, your text is the one that stays, on the page of the plugin and on the Edit Media screen alike. When you click the button, the suggestion is saved only after you click Update.

= Does it work in the media modal inside the editor? =

The button appears on the full Edit Media screen: open an image in Media - Library and choose Edit more details, or click the image title in the list view. It is not in the small media window of the editor. Automatic filling works wherever you upload, also from inside the editor: there the picture gets its description when you publish, schedule or update the article. A picture whose title the plugin does not use by itself waits in the list.

= What happens with images titled like IMG_1234? =

Nothing is proposed; the field for your own words stands open in the card of the picture. A camera name says nothing about the picture. WordPress usually takes the title from the file name, so a file called `IMG_1234.jpg` is usually titled `IMG_1234`; if the photo carries its own title inside the file, that title is used instead. Describe the image in your own words, or give the file a real name before you upload it.

= Does it reach the pictures in articles I published long ago? =

Yes. You do not have to open the articles. While a page is shown, a picture whose description is empty in the article gets the one from the Media Library: in articles made with the old editor, the block editor and Elementor. Nothing is written into the article. A picture that the theme marks as decoration (role="presentation" or aria-hidden) is left alone, and so is a background picture made with styles. If one of the usual cache plugins keeps copies of your pages, the page “Alt Text: picture descriptions” names it and has a button for editors and administrators that asks it for new pages.

= Can I undo what the plugin filled in? =

Yes. After you add descriptions in Media → Alt Text: picture descriptions, the button "Put it back as it was: remove … descriptions" stands under the result until you leave the page or add the next ones. Later you find everything on the tab "All descriptions": remove one description, several, or all that the plugin made. A suggestion you saved yourself with Update counts there as the text of a person; but if the words are exactly those the plugin itself once added to that picture, they can still be listed as the plugin's. What was removed can be brought back word for word. The button under the result removes a text only while it is still exactly the one the plugin wrote; a text you changed stays.

= What happens to my data if I delete the plugin? =

The alt texts stay in the media library - they belong to it, not to this plugin. Pictures in articles written before they were described are without them again, because the plugin put them there only while the page was shown. The plugin's own settings and list of actions stay too, unless you tick "Also delete the settings of the plugin and its lists of the descriptions it made" and save the settings before deleting.

== Screenshots ==

1. Pictures without a description: a proposal made from the name of each. Nothing is added until you tick it and press the button.
2. After the button: the ticked pictures have their descriptions, and each one can be put back as it was.
3. All descriptions: who wrote each one. Find, change, remove and bring back.
4. The button on the page of one picture fills in a suggestion. It is saved when you press Update.
5. Settings: new pictures, the button on the page of a picture, and what happens if you delete the plugin.

== Changelog ==

= 1.10.9 =
* When you remove a description or put it back as it was, only the words you saw are taken away. Words saved at the same moment in another window stay, and you are told.
* On an old site whose database keeps text in an older character set, letters it cannot keep (for example ř or an emoji) are no longer stored as "?". The screen names the letters.
* On a phone the "Up" button stands in a strip of its own and no longer lies on other buttons.


= 1.10.8 =
* On an old site whose database keeps text in an older character set, a description with letters such as é, ñ or ü can be corrected and removed again. Before, the old words stayed on the picture.

= 1.10.7 =
* Your own words stay even if you save them at the very moment the plugin adds a description to the same picture. Before, the screen could say "saved" while the text of the plugin stood there.
* A new picture uploaded into an article gets its automatic description when the article is published or updated. Before, the headline of an article not saved yet could become the description.
* A field you opened while the plugin was adding descriptions stays open with your words in it, and you see what the plugin has added.
* "Change" no longer brings back an older text you had only looked at. The field shows the description as the list shows it, or what you typed yourself and have not saved; if another text was saved on the site meanwhile, you see it when you press "Save the description".
* When your site refuses to save, the screen says how many descriptions were not added.
* The button on the Edit Media screen stands under the alt text field on every screen.
* This description and the settings say more exactly what the buttons are called, where they stand and who can change the language.

= 1.10.6 =
* When you save the settings in one window and switch something off in another one at the same moment, it stays switched off.

= 1.10.5 =
* The "Up" button stays low: it never climbs the screen and never lies on a price, a reason or a button. When there is no room, it waits.

= 1.10.4 =
* When the language of the plugin could not be changed, you read why, in the language of your screen: you are signed out, or the page has been open too long.
* The advice about "Yours" stands in the full list only when you have such descriptions.

= 1.10.3 =
* When your site cannot bring a description back or remove one, the button stays in its place and the reason stands beside it. After the next press that works, nothing of the old message is left.
* The settings name the true reason too: you are signed out, or the page has been open too long. Your choice stays on the screen.
* A second button pressed while your site still answers the first one is not lost: it is done right after it.
* A search that finds nothing no longer leaves an empty strip under the list, and the list of removed descriptions has no empty half.
* A name like "cat_600x400@2x" gives "Cat", and "white-dog-1024x768-1-scaled" gives "White dog".

= 1.10.2 =
* A description a person wrote stays, whatever other windows are open and however long you think: in the full list the button that ticks all does not tick it, and a text changed after you ticked it is not removed. The number on the button is the number of descriptions it removes.
* When a press is refused, the message stays on the screen and names the true reason: the site could not save, it did not answer, the page has been open too long, or you are signed out.
* Every description can be changed, removed and brought back letter for letter, also with "<", "%" or a line break in it. What you type is stored with every sign, in one line; words that a browser would take for code ("<b") are not stored, and the plugin says why.
* The numbers beside the filters follow every change at once.
* The size of a file ("1024x768") and "%20" in the place of a space no longer get into a description, and "iPhone" keeps its small letter.
* Before a long work the screen says about how long it takes.
* Two open tabs of settings no longer write over each other: what you changed in each of them is saved, and the screen says so.
* A description made by itself at the upload stands under "From names" in the list; before, the list called it a person's.
* All 15 translations are complete.

= 1.10.1 =
* Fixed: the settings could be saved only once without loading the page anew; the second time the screen said "saved" and nothing was stored.
* On a phone the name of the plugin stands on its own line, and a tick in a list moves nothing.
* When a search finds nothing, the plugin says what to try.

= 1.10.0 =
* A title in other letters than your site is no longer offered as a description.
* A title that several pictures share, with only the number different, is no longer offered either.
* Where the plugin has nothing to offer, the field with the microphone and the button "Save the description" stand open at once, and the screen says why.
* If no picture has a usable title, the page begins with the pictures you describe yourself and promises nothing else.
* On upload, a title with a number in it is not used by itself: the picture waits for you in the list.
* Fixed: many Hindi titles were taken for titles that say nothing.
* Descriptions saved before stay as they are.

= 1.9.1 =
* Easier to find: the item in the menu "Media", the page and the list of plugins begin with the name, "Alt Text: picture descriptions".
* After activation one button "Open" on the page "Plugins"; it goes for good once you have opened the plugin.
* One place ticks all pictures: above the list. The button under the list only adds the descriptions you ticked.

= 1.9.0 =
* One new look: white cards, larger letters, buttons instead of tabs. What opens keeps its name, and everything it opened stands in one frame.
* The languages stand side by side beside the globe; the button "Up" comes on short pages too.
* From the settings a link leads straight to the page of a picture where the button of the plugin stands.

= 1.8.0 =
* New tab "All descriptions": every picture that has a description, whoever wrote it, in one list with one search. What you wrote yourself is found there too.
* The first screen shows two heaps, each with its number and reason: names the plugin understood, and pictures you describe yourself.
* The language of the plugin is a choice of its own; a globe on every screen brings you back to a language you read.
* A large button "Up" on long pages.
* After you save a description, its card gets as low as its words.
* Every grey example begins with "For example".

= 1.7.0 =
* All ticked pictures get a description. Before, with more than 25 pictures ticked, only a part of them did, and the screen did not say so.
* Two windows at work at the same time no longer lose a part of the list of added descriptions.
* A description that is taken off and put back: the card stands whole again, as often as you like, and it is not ticked by itself.
* A description a person has changed is left alone when many are removed, and the screen says so.
* Every button that takes you down the page has a way back, and the Back button of the browser stays inside the plugin.
* A changed setting says beside itself that it is not saved yet and what to press. "Saved" is said only when it is really stored.
* "Tick all" stands above the list, the number of ticked pictures beside it.
* The screen is shown when it is ready, not piece by piece.
* An author sees truly which pictures he may not describe, and who can do it.
* Fixed: a backslash in the name of a picture was lost in the description.

= 1.6.0 =
* Nothing jumps any more: a press changes only its own card, the page and the menu of WordPress stay where they are.
* A description now reaches the pictures that already stand in your articles, old ones too. The text of the articles does not change.
* The page of the plugin says where the descriptions stand, and what to press when a cache plugin keeps copies of your pages.
* Every description made from a name stands in a list with ticks: find it, change it, remove one or all, bring one or all back. The list keeps what you added earlier too.
* The button that adds descriptions stays in sight while you read the list.
* A search among the pictures without a description, with a microphone and a bin.
* A new look: a clear line between sections, links on lines of their own, large ticks that stay white in a dark theme.
* Fixed: an apostrophe or a dash in the title of a picture came into the description as a code like "&#8217;".
* The settings say in two short lists what stays and what goes if you delete the plugin.

= 1.5.4 =
* Every screen is translated in full in all 15 languages that come inside the plugin.

= 1.5.3 =
* This description is clearer: what the plugin does, where the button is, what can be undone, and what your browser can send outside your site. The plugin works as before

= 1.5.2 =
* If your WordPress is in a variant of a language the plugin has (Spanish of Mexico, German of Austria, Portuguese of Brazil), the screens are in that language and not in English
* If you ticked "Also delete the settings of the plugin", the notes that live for two minutes are deleted too

= 1.5.1 =
* This description says more exactly what your browser sends when you dictate, and what the plugin keeps in your database
* Fixed: after you cleared a field and dictated again, a space stood before the first word

= 1.5.0 =
* You write a description in the card of the picture itself, with a microphone, a bin and “Bring the text back”. Click the image to enlarge it. The card shows the title of the associated article
* Before descriptions are removed in bulk you see the list with ticks; what was removed can be brought back
* Buttons at the top of a long page lead to its parts
* While the plugin works, a running panel says what is being done and how many of how many; it stands still when your system asks for less motion
* A second copy of the plugin switched on by mistake does nothing and says so; deleting it removes nothing the first one works with

= 1.3.8 =
* Every screen in plain words, in all 16 languages: what a picture description is for, what the button does and how to take it back. The menu item is now "Picture descriptions". The plugin works as before
* The settings page has no overview cards any more: they repeated the settings below them

= 1.3.7 =
* Clearer wording in the 15 translations: one way of addressing you, one name for each button

= 1.3.6 =
* New: the button "Write to the developer" beside the title of each screen and under a message that something went wrong. It is only a link; the plugin itself still sends nothing

= 1.3.5 =
* Fixed: after filling the last page of Media - Alt Text, the screen said that no image was left, although the pages before it still had some
* An image whose title is only the headline of its own article is no longer ticked beforehand and not filled by itself on upload; you can still tick it

= 1.3.4 =
* One Ukrainian sentence corrected

= 1.3.3 =
* Titles made of file codes ("article-featured-s6zbpqnmrg", "cover-214-sa357-v2") are no longer proposed
* New: "Undo the latest fill" on Media - Alt Text
* The line under each setting says what is true right now
* Media - Alt Text is easier to read on a phone

= 1.3.2 =
* Fixed: if a person saves alt text at the very same moment as a fill on upload or in bulk, and the image had no alt text row yet, only the person's text is kept; the plugin takes its own text back and does not count that fill-in
* Readme: the examples now speak about the image title, which a photo can carry inside the file

= 1.3.1 =
* Fixed: text you type into the alt text field while the button is working is now kept; the answer no longer writes over it
* Fixed: Media - Alt Text and filling on upload write only if the alt text is still empty at the moment of writing, so a text saved meanwhile in another tab is never replaced
* The proposal comes from the image title (which WordPress usually takes from the file name); the readme and all 16 languages now say so
* Media - Alt Text accepts images only and no longer shows a Select all box that did nothing
* The counter and the list of actions grow only after the text was really written
* The settings screen says exactly what the Paused state does and does not stop

= 1.3.0 =
* The plugin is now called Newsagent Alt Text (renamed from Agent Auto Alt Text, the name of the first submission)
* All three settings are cleaned when saved
* The button accepts image attachments only
* Fixed: the translations that come inside the plugin are now really loaded; before, a plugin installed from a ZIP showed English only
* Readme says plainly what makes the plugin different
