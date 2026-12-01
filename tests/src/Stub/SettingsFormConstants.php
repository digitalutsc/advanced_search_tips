<?php

namespace Drupal\Tests\advanced_search_tips\Stub;

/**
 * The constants of advanced_search's SettingsForm (2.4.x).
 *
 * The advanced_search module is not a dependency of advanced_search_tips and
 * CI does not install it, but advanced_search_tips_form_submit() reads the
 * config keys from \Drupal\advanced_search\Form\SettingsForm. Tests alias
 * this class to that name when the real one is missing.
 */
final class SettingsFormConstants {

  const CONFIG_NAME = 'advanced_search.settings';

  const SEARCH_QUERY_PARAMETER = 'search_query_parameter';

  const SEARCH_RECURSIVE_PARAMETER = 'search_recursive_parameter';

  const SEARCH_ADD_OPERATOR = 'search_add_operator';

  const SEARCH_REMOVE_OPERATOR = 'search_remove_operator';

  const FACET_TRUNCATE = 'facet_truncate';

  const EDISMAX_SEARCH_FLAG = 'lucene_on_off';

  const EDISMAX_SEARCH_LABEL = 'lucene_label';

  const SEARCH_ALL_FIELDS_FLAG = 'all_fields_on_off';

  const RECURSIVE_FLAG = 'recursive';

  const DISPLAY_LIST_FLAG = 'list_on_off';

  const DISPLAY_GRID_FLAG = 'grid_on_off';

  const DISPLAY_DEFAULT = 'default-display-mode';

}
