<?php
namespace Sheyda\Panel\Components;

require_once dirname( __FILE__ ) . '/BuiltInComponents.php';

function sheyda_panel_register_builtin_components( ComponentRegistry $registry ) {
	$components = array(
		'button' => ButtonComponent::class,
		'switch' => SwitchComponent::class,
		'toggle' => SwitchComponent::class,
		'input' => InputComponent::class,
		'select' => SelectComponent::class,
		'multi_text' => MultiTextComponent::class,
		'color' => ColorPickerComponent::class,
		'checkbox' => CheckboxComponent::class,
		'radio' => RadioComponent::class,
		'textarea' => TextareaComponent::class,
		'button_set' => ButtonSetComponent::class,
		'datetime_picker' => DateTimePickerComponent::class,
		'date_range' => DateRangeComponent::class,
		'notice' => NoticeComponent::class,
		'slider' => SliderComponent::class,
		'spinner' => SpinnerComponent::class,
		'image' => ImageComponent::class,
		'image_select' => ImageSelectComponent::class,
		'file_selector' => FileSelectorComponent::class,
		'repeater' => RepeaterComponent::class,
		'tab' => TabComponent::class,
		'ace_editor' => AceEditorComponent::class,
		'icon_picker' => IconPickerComponent::class,
		'divider' => DividerComponent::class,
		'text_editor' => TextEditorComponent::class,
	);
	foreach ( $components as $type => $class ) {
		if ( ! $registry->has( $type ) ) {
			$registry->register( $type, $class );
		}
	}
}
