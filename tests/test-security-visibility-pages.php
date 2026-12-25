<?php
/**
 * Security regression tests: pages, feeds and the XML sitemap keep the content
 * of an unpublished doc out of sight (invariants 1, 7 and 8).
 *
 * @package WeDocs
 */

require_once __DIR__ . '/support/class-wedocs-visibility-testcase.php';

/**
 * On the site as it is.
 */
class WeDocs_Security_Visibility_Pages_Test extends WeDocs_Visibility_TestCase {}
