<?php
/**
 * Sheyda Panel Catalog.
 *
 * @package SheydaPanel
 */

namespace Sheyda\Panel\Components;

/** Map canonical Component names and their supported aliases to concrete classes. */
final class Catalog {
	const TYPES = array(
		'ace_editor'      => AceEditor\AceEditorComponent::class,
		'button'          => Button\ButtonComponent::class,
		'button_set'      => ButtonSet\ButtonSetComponent::class,
		'checkbox'        => Checkbox\CheckboxComponent::class,
		'color'           => ColorPicker\ColorPickerComponent::class,
		'date_range'      => DateRange\DateRangeComponent::class,
		'datetime_picker' => DateTimePicker\DateTimePickerComponent::class,
		'divider'         => Divider\DividerComponent::class,
		'file_selector'   => FileSelector\FileSelectorComponent::class,
		'icon_picker'     => IconPicker\IconPickerComponent::class,
		'image'           => Image\ImageComponent::class,
		'image_select'    => ImageSelect\ImageSelectComponent::class,
		'input'           => Input\InputComponent::class,
		'multi_text'      => MultiText\MultiTextComponent::class,
		'notice'          => Notice\NoticeComponent::class,
		'radio'           => Radio\RadioComponent::class,
		'repeater'        => Repeater\RepeaterComponent::class,
		'select'          => Select\SelectComponent::class,
		'slider'          => Slider\SliderComponent::class,
		'spinner'         => Spinner\SpinnerComponent::class,
		'switch'          => SwitchControl\SwitchControlComponent::class,
		'tab'             => Tab\TabComponent::class,
		'text_editor'     => TextEditor\TextEditorComponent::class,
		'textarea'        => Textarea\TextareaComponent::class,
		'toggle'          => SwitchControl\SwitchControlComponent::class,
		'code'            => AceEditor\AceEditorComponent::class,
		'info_bar'        => Notice\NoticeComponent::class,
	);
}
