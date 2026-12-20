<?php

namespace GrommasDietz\BatchActions\Field;

use Kirby\Form\Field\FileListField as NativeFileListField;

/**
 * The native `filelist` field with field batch actions.
 * Plugins that replace the `filelist` field can extend this class.
 */
class FileListField extends NativeFileListField
{
    use HasBatchActions;
}
