<?php

namespace GrommasDietz\BatchActions\Field;

use Kirby\Form\Field\PageListField as NativePageListField;

/**
 * The native `pagelist` field with status and field batch actions.
 * Plugins that replace the `pagelist` field can extend this class.
 */
class PageListField extends NativePageListField
{
    use HasBatchActions;
}
