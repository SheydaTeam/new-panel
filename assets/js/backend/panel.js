(function($) {
	$(document).ready(function(){
		// Sidebar
		$('.shp_menu-item:not(.open), .shp_menu-item.open .shp_menu-item-title-wrap').on('click', function() {
			let $item;
			if($(this).hasClass("shp_menu-item-title-wrap")) {
				$item = $(this).closest('.shp_menu-item');
			} else {
				$item = $(this);
			}
			let prevActive = $item.siblings('.open');
			prevActive.find('.shp_menu-item-sub-wrap').slideUp();
			prevActive.removeClass('open');
			$item.toggleClass('open');
			$item.find('.shp_menu-item-sub-wrap').slideToggle({
				start: function() {
					$(this).css('display', 'flex')
				}
			});
		});
		$('.shp_menu-item.open .shp_menu-item-sub-wrap').slideDown({
			start: function() {
				$(this).css('display', 'flex')
			}
		});

		// Toggle status by section head toggle
		$('.shp_content-head-status input').on('change', function() {
			let disabledClass = 'shp_content-body-disabled';
				body = $(this).closest('.shp_content-wrap').find('.shp_content-body');
			if($(this).prop('checked')) {
				body.removeClass(disabledClass)
			} else {
				body.addClass(disabledClass)
			}
		})

		$('#shp_toolbox-search').on('click', function() {
			$('#shp_header-search').focus();
		})

		let selects = $('.sheyda-select');
		if(selects.length) {
			selects.each(function() {
				$(this).select2();
			})
		}

		Coloris({
			theme: 'pill',
			themeMode: 'auto',
			formatToggle: true,
			swatches: [
				'DarkSlateGray',
				'#2a9d8f',
				'#e9c46a',
				'coral',
				'rgb(231, 111, 81)',
				'Crimson',
				'#023e8a',
				'#0077b6',
				'hsl(194, 100%, 39%)',
				'#00b4d8',
				'#48cae4'
			],
			onChange: (color, inputEl) => {
				console.log(`The new color is ${color}`);
			}
		});

		let pdConfigs = {
			inline: false,
			format: "YYYY-MM-DD HH:mm",
			viewMode: "day",
			initialValue: '',
			autoClose: true,
			position: "auto",
			onlySelectOnDate: true,
			calendarType: 'persian',
			inputDelay: 1,
			observer: false,
			minDate: new Date().getTime(),
			calendar: {
				persian: {
					locale: "fa",
					showHint: true,
					leapYearMode: "astronomical"
				},
				gregorian: {
					locale: "en",
					showHint: false
				}
			},
			navigator: {
				enabled: true,
				scroll: {
					enabled: true
				},
				text: {
					btnNextText: "<",
					btnPrevText: ">"
				}
			},
			toolbox: {
				enabled: true,
				calendarSwitch: {
					enabled: true,
					format: "MMMM"
				},
				todayButton: {
					enabled: true,
					text: {
						fa: 'امروز',
						en: "Today"
					}
				},
				submitButton: {
					enabled: true,
					text: {
						fa: 'تایید',
						en: "Submit"
					}
				},
				text: {
					btnToday: 'امروز',
				},
			},
			timePicker: {
				enabled: true,
				step: 1,
				hour: {
					enabled: true,
					step: null
				},
				minute: {
					enabled: true,
					step: null
				},
				second: {
					enabled: true,
					step: null
				},
				meridian: {
					enabled: false
				}
			},
			dayPicker: {
				enabled: true,
				titleFormat: "YYYY MMMM"
			},
			monthPicker: {
				enabled: true,
				titleFormat: "YYYY"
			},
			yearPicker: {
				enabled: true,
				titleFormat: "YYYY"
			},
			responsive: true,
			template: "<div id=\"plotId\" class=\"mj-datepicker-plot-area datepicker-plot-area {{cssClass}}\">\n    {{#navigator.enabled}}\n        <div data-navigator class=\"datepicker-navigator\">\n            <div class=\"pwt-btn pwt-btn-next\">{{navigator.text.btnNextText}}</div>\n            <div class=\"pwt-btn pwt-btn-switch\">{{navigator.switch.text}}</div>\n            <div class=\"pwt-btn pwt-btn-prev\">{{navigator.text.btnPrevText}}</div>\n        </div>\n    {{/navigator.enabled}}\n    <div class=\"datepicker-grid-view\" >\n    {{#days.enabled}}\n        {{#days.viewMode}}\n        <div class=\"datepicker-day-view\" >    \n            <div class=\"month-grid-box\">\n                <div class=\"header\">\n                    <div class=\"title\"></div>\n                    <div class=\"header-row\">\n                        {{#weekdays.list}}\n                            <div class=\"header-row-cell\">{{.}}</div>\n                        {{/weekdays.list}}\n                    </div>\n                </div>    \n                <table cellspacing=\"0\" class=\"table-days\">\n                    <tbody>\n                        {{#days.list}}\n                           \n                            <tr>\n                                {{#.}}\n                                    {{#enabled}}\n                                        <td data-date=\"{{dataDate}}\" data-unix=\"{{dataUnix}}\" >\n                                            <span  class=\"{{#otherMonth}}other-month{{/otherMonth}}\">{{title}}</span>\n                                            {{#altCalendarShowHint}}\n                                            <i  class=\"alter-calendar-day\">{{alterCalTitle}}</i>\n                                            {{/altCalendarShowHint}}\n                                        </td>\n                                    {{/enabled}}\n                                    {{^enabled}}\n                                        <td data-date=\"{{dataDate}}\" data-unix=\"{{dataUnix}}\" class=\"disabled\">\n                                            <span class=\"{{#otherMonth}}other-month{{/otherMonth}}\">{{title}}</span>\n                                            {{#altCalendarShowHint}}\n                                            <i  class=\"alter-calendar-day\">{{alterCalTitle}}</i>\n                                            {{/altCalendarShowHint}}\n                                        </td>\n                                    {{/enabled}}\n                                    \n                                {{/.}}\n                            </tr>\n                        {{/days.list}}\n                    </tbody>\n                </table>\n            </div>\n        </div>\n        {{/days.viewMode}}\n    {{/days.enabled}}\n    \n    {{#month.enabled}}\n        {{#month.viewMode}}\n            <div class=\"datepicker-month-view\">\n                {{#month.list}}\n                    {{#enabled}}               \n                        <div data-month=\"{{dataMonth}}\" class=\"month-item {{#selected}}selected{{/selected}}\">{{title}}</small></div>\n                    {{/enabled}}\n                    {{^enabled}}               \n                        <div data-month=\"{{dataMonth}}\" class=\"month-item month-item-disable {{#selected}}selected{{/selected}}\">{{title}}</small></div>\n                    {{/enabled}}\n                {{/month.list}}\n            </div>\n        {{/month.viewMode}}\n    {{/month.enabled}}\n    \n    {{#year.enabled }}\n        {{#year.viewMode }}\n            <div class=\"datepicker-year-view\" >\n                {{#year.list}}\n                    {{#enabled}}\n                        <div data-year=\"{{dataYear}}\" class=\"year-item {{#selected}}selected{{/selected}}\">{{title}}</div>\n                    {{/enabled}}\n                    {{^enabled}}\n                        <div data-year=\"{{dataYear}}\" class=\"year-item year-item-disable {{#selected}}selected{{/selected}}\">{{title}}</div>\n                    {{/enabled}}                    \n                {{/year.list}}\n            </div>\n        {{/year.viewMode }}\n    {{/year.enabled }}\n    \n    </div>\n    {{#time}}\n    {{#enabled}}\n    <div class=\"datepicker-time-view\">\n        {{#hour.enabled}}\n            <div class=\"hour time-segment\" data-time-key=\"hour\">\n                <div class=\"up-btn\" data-time-key=\"hour\">▲</div>\n                <input value=\"{{hour.title}}\" type=\"text\" placeholder=\"hour\" class=\"hour-input\">\n                <div class=\"down-btn\" data-time-key=\"hour\">▼</div>                    \n            </div>       \n            <div class=\"divider\">\n                <span>:</span>\n            </div>\n        {{/hour.enabled}}\n        {{#minute.enabled}}\n            <div class=\"minute time-segment\" data-time-key=\"minute\" >\n                <div class=\"up-btn\" data-time-key=\"minute\">▲</div>\n                <input disabled value=\"{{minute.title}}\" type=\"text\" placeholder=\"minute\" class=\"minute-input\">\n                <div class=\"down-btn\" data-time-key=\"minute\">▼</div>\n            </div>        \n            <div class=\"divider second-divider\">\n                <span>:</span>\n            </div>\n        {{/minute.enabled}}\n        {{#second.enabled}}\n            <div class=\"second time-segment\" data-time-key=\"second\"  >\n                <div class=\"up-btn\" data-time-key=\"second\" >▲</div>\n                <input disabled value=\"{{second.title}}\"  type=\"text\" placeholder=\"second\" class=\"second-input\">\n                <div class=\"down-btn\" data-time-key=\"second\" >▼</div>\n            </div>\n            <div class=\"divider meridian-divider\"></div>\n            <div class=\"divider meridian-divider\"></div>\n        {{/second.enabled}}\n        {{#meridian.enabled}}\n            <div class=\"meridian time-segment\" data-time-key=\"meridian\" >\n                <div class=\"up-btn\" data-time-key=\"meridian\">▲</div>\n                <input disabled value=\"{{meridian.title}}\" type=\"text\" class=\"meridian-input\">\n                <div class=\"down-btn\" data-time-key=\"meridian\">▼</div>\n            </div>\n        {{/meridian.enabled}}\n    </div>\n    {{/enabled}}\n    {{/time}}\n    \n    {{#toolbox}}\n    {{#enabled}}\n    <div class=\"toolbox\">\n        {{#toolbox.submitButton.enabled}}\n            <div class=\"pwt-btn-submit\">{{submitButtonText}}</div>\n        {{/toolbox.submitButton.enabled}}        \n        {{#toolbox.todayButton.enabled}}\n            <div class=\"pwt-btn-today\">{{todayButtonText}}</div>\n        {{/toolbox.todayButton.enabled}}        \n        {{#toolbox.calendarSwitch.enabled}}\n            <div class=\"pwt-btn-calendar\">{{calendarSwitchText}}</div>\n        {{/toolbox.calendarSwitch.enabled}}\n    </div>\n    {{/enabled}}\n    {{^enabled}}\n        {{#onlyTimePicker}}\n        <div class=\"toolbox\">\n            <div class=\"pwt-btn-exit\">{{text.btnExit}}</div>\n        </div>\n        {{/onlyTimePicker}}\n    {{/enabled}}\n    {{/toolbox}}\n</div>\n",
		};
		function initDatePicker() {
			if($('.shp_datepicker-input').length) {
				$('.shp_datepicker-input:not(.pwt-datepicker-input-element)').each(function() {
					let pd = $(this).mjpersianDatepicker(pdConfigs),
						time = $(this).attr('data-time');
					if(parseInt(time) > 0) {
						time *= 1000;
						let localOffset = new Date(time).getTimezoneOffset() * 60000;
						time = new Date(time + localOffset);
						pd.setDate(time);
					} else {
						$(this).val('');
					}
				})
			}
		}
		initDatePicker();

		let slider1 = $('#slider-1').slider({
			range: "min",
			min: 0,
			slide: function( event, ui ) {
				$( this ).parent().find('.shp_slider-value').val( ui.value );
			}
		});
		$('#slider-1').data('slider', slider1);
		let slider2 = $('#slider-2').slider({
			range: true,
			min: 0,
			max: 500,
			values: [ 75, 300 ],
			slide: function( event, ui ) {
				$( this ).parent().find('.shp_slider-value').val( ui.values[ 0 ] + "-" + ui.values[ 1 ] );
			}
		});
		$('#slider-2').data('slider', slider2);
		let slider3 = $('#slider-3').slider({
			range: "min",
			min: 0,
			create: function() {
				$('#custom-handle').text( $( this ).slider( "value" ) );
			},
			slide: function( event, ui ) {
				$('#custom-handle').text( ui.value );
				$( this ).parent().find('.shp_slider-value').val( ui.value );
			}
		});
		$('#slider-3').data('slider', slider3);

		$('.shp_slider-value').on('change', function() {
			let slider = $(this).closest('.shp_slider-wrap').find('.shp_slider').data('slider');
			slider.slider('value', $(this).val())
		});

		// Notice
		$(document).on('click', '.shp_notice-button-close-icon', function() {
			$(this).closest('.shp_notice').fadeOut({
				complete: function() {
					$(this).remove();
				}
			});
		})

		// Spinner btns
		$('.shp_spinner-btn').on('click', function(e) {
			e.preventDefault();
			let $input = $(this).siblings('.shp_spinner'),
				currentValue = Number($input.val()),
				min = $input.attr('min'),
				max = $input.attr('max'),
				type = $(this).attr('data-type'),
				newValue;
			if(isNaN(currentValue)) {
				currentValue = 0;
			}
			console.log(type)
			if(type == 'plus') {
				newValue = ++currentValue;
			} else {
				newValue = --currentValue;
			}

			if(typeof min != 'undefined' && newValue < min) {
				newValue = min;
			}
			if(typeof max != 'undefined' && newValue > max) {
				newValue = max;
			}
			$input.val(newValue).trigger('change');
		})

		// Tab component
		$('.shp_tab-head-item').on('click', function (e) {
			if ($(this).hasClass('active')) return;

			if ($(this).index() > $('.shp_tab-head-item.active').index()) {
				$('.shp_tab-head-item.active').removeClass('active');
				$(this).addClass('active');
				$('.shp_tab-head-indicator').animate({
					left: $(this).position().left
				}, 150).animate({
					right: $('.shp_tab-head').innerWidth() - $(this).position().left - $(this).outerWidth()
				}, 150);

			} else {
				$('.shp_tab-head-item.active').removeClass('active');
				$(this).addClass('active');
				$('.shp_tab-head-indicator').animate({
					right: $('.shp_tab-head').innerWidth() - $(this).position().left - $(this).outerWidth()
				}, 150).animate({
					left: $(this).position().left
				}, 150);
			}
		});

		$(document).on('click', '.shp_repeater-item-head', function() {
			$(this).siblings('.shp_repeater-item-body').slideToggle('fast');
		})

		$(document).on('click', '.shp_multitext-item-remove-text', function() {
			$(this).parent().remove();
		})
		
	});
})(jQuery);