<?php
/**
 * Every result, explained in plain English.
 *
 * @package PlainlyLinked
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What a result means and what to do about it.
 *
 * @param string $result Result code, such as "gone".
 * @param string $kind   "link" or "image".
 * @return array{title:string,what:string,todo:string}
 */
function plainly_linked_explain( $result, $kind = 'link' ) {
	/**
	 * Lets add-ons change an explanation, or explain results of their own.
	 *
	 * @param array  $text   Title, what it means and what to do.
	 * @param string $result Result code.
	 * @param string $kind   "link", "image" or a kind an add-on added.
	 */
	return apply_filters( 'plainly_linked_explain', plainly_linked_explain_text( $result, $kind ), $result, $kind );
}

/**
 * The built-in explanations.
 *
 * @param string $result Result code.
 * @param string $kind   "link" or "image".
 * @return array{title:string,what:string,todo:string}
 */
function plainly_linked_explain_text( $result, $kind ) {
	$image = 'image' === $kind;

	switch ( $result ) {
		case 'gone':
			return $image ? array(
				'title' => __( 'This picture is missing', 'plainly-linked' ),
				'what'  => __( 'There is no picture at this address any more, so visitors see an empty space or a broken picture icon.', 'plainly-linked' ),
				'todo'  => __( 'Open the page in the editor and choose the picture again, or take it out.', 'plainly-linked' ),
			) : array(
				'title' => __( 'This page is gone', 'plainly-linked' ),
				'what'  => __( 'The website answered, but it has no page at this address. Visitors who click will see a “not found” message.', 'plainly-linked' ),
				'todo'  => __( 'Change the link to a page that works, or remove the link and keep the words.', 'plainly-linked' ),
			);
		case 'missing':
			return array(
				'title' => $image ? __( 'This picture is missing', 'plainly-linked' ) : __( 'This file is missing', 'plainly-linked' ),
				'what'  => __( 'The file is no longer in your uploads folder. It was probably deleted from the Media Library.', 'plainly-linked' ),
				'todo'  => $image
					? __( 'Open the page in the editor and choose the picture again, or take it out.', 'plainly-linked' )
					: __( 'Upload the file again and link to the new copy, or remove the link.', 'plainly-linked' ),
			);
		case 'trash':
			return array(
				'title' => __( 'This page is in your Trash', 'plainly-linked' ),
				'what'  => __( 'The link goes to one of your own pages, and that page was moved to the Trash.', 'plainly-linked' ),
				'todo'  => __( 'Take the page out of the Trash, or link to a different page.', 'plainly-linked' ),
			);
		case 'draft':
			return array(
				'title' => __( 'This page isn’t published', 'plainly-linked' ),
				'what'  => __( 'The link goes to one of your own pages that visitors can’t see yet. It is a draft, private or waiting to be published.', 'plainly-linked' ),
				'todo'  => __( 'Publish the page, or link to a different one.', 'plainly-linked' ),
			);
		case 'typo':
			return array(
				'title' => __( 'The address is typed wrong', 'plainly-linked' ),
				'what'  => __( 'The start of a web address should be https:// and this one is incomplete, so browsers look for it on your own site.', 'plainly-linked' ),
				'todo'  => __( 'Press “Change link” to use the corrected address.', 'plainly-linked' ),
			);
		case 'nosite':
			return array(
				'title' => __( 'This website can’t be found', 'plainly-linked' ),
				'what'  => __( 'We tried twice and no website was found at this address. It may have closed or moved, or the address may have a typing mistake.', 'plainly-linked' ),
				'todo'  => __( 'Check the spelling. If it’s right, link to a different site or remove the link.', 'plainly-linked' ),
			);
		case 'server':
			return array(
				'title' => __( 'This website is having trouble', 'plainly-linked' ),
				'what'  => __( 'We tried twice and the website showed an error of its own. This often clears up within a day or two.', 'plainly-linked' ),
				'todo'  => __( 'Check again tomorrow. If it still fails, link somewhere else.', 'plainly-linked' ),
			);
		case 'timeout':
			return array(
				'title' => __( 'This website is too slow to answer', 'plainly-linked' ),
				'what'  => __( 'We tried twice and gave up waiting. The website may be busy, or it may ignore link checkers.', 'plainly-linked' ),
				'todo'  => __( 'Open the link yourself. If it works for you, press “It’s fine, hide this”.', 'plainly-linked' ),
			);
		case 'noanswer':
			return array(
				'title' => __( 'This website didn’t answer', 'plainly-linked' ),
				'what'  => __( 'We tried twice and the connection failed. The website may be down, or it may turn link checkers away.', 'plainly-linked' ),
				'todo'  => __( 'Open the link yourself. If it works for you, press “It’s fine, hide this”.', 'plainly-linked' ),
			);
		case 'ssl':
			return array(
				'title' => __( 'We couldn’t confirm the secure connection', 'plainly-linked' ),
				'what'  => __( 'The website’s security certificate has a problem. Some browsers may show visitors a warning.', 'plainly-linked' ),
				'todo'  => __( 'Open the link yourself. If you see a warning, link somewhere else. If not, press “It’s fine, hide this”.', 'plainly-linked' ),
			);
		case 'blocked':
			return array(
				'title' => __( 'Probably fine: this website turns link checkers away', 'plainly-linked' ),
				'what'  => __( 'Some websites only let people in, not tools. That doesn’t mean the link is broken.', 'plainly-linked' ),
				'todo'  => __( 'Open the link yourself. If it works for you, press “It’s fine, hide this”.', 'plainly-linked' ),
			);
		case 'self':
			return array(
				'title' => __( 'We couldn’t check this page on your own site', 'plainly-linked' ),
				'what'  => __( 'Your web host doesn’t let your site visit its own pages, or the site is behind a password.', 'plainly-linked' ),
				'todo'  => __( 'Open the link yourself to make sure it works.', 'plainly-linked' ),
			);
		case 'moved':
			return array(
				'title' => __( 'This link works, but it has moved', 'plainly-linked' ),
				'what'  => __( 'Visitors still get there, because the old address sends them on to a new one. The old address could stop working one day.', 'plainly-linked' ),
				'todo'  => __( 'When you have a minute, change the link to the new address.', 'plainly-linked' ),
			);
		case 'movedhome':
			return array(
				'title' => __( 'This link now goes to a home page', 'plainly-linked' ),
				'what'  => __( 'The address used to be a particular page. Now it sends visitors to the website’s home page, so the page itself is probably gone.', 'plainly-linked' ),
				'todo'  => __( 'Open the link and see if it still makes sense. If not, change or remove it.', 'plainly-linked' ),
			);
		case 'ok':
			return array(
				'title' => __( 'This link works', 'plainly-linked' ),
				'what'  => '',
				'todo'  => '',
			);
	}

	return array(
		'title' => __( 'Waiting to be checked', 'plainly-linked' ),
		'what'  => '',
		'todo'  => '',
	);
}
