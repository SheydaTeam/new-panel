### Supported format templates

Copy a template into **Format**. It controls the visible date in `datetime_picker` and both endpoints in `date_range`. Examples use the Persian calendar and Persian digits.

| Template | Example display |
| --- | --- |
| `YYYY-MM-DD` | ۱۴۰۴-۰۲-۰۵ |
| `YYYY/MM/DD` | ۱۴۰۴/۰۲/۰۵ |
| `DD/MM/YYYY` | ۰۵/۰۲/۱۴۰۴ |
| `YYYY/M/D` | ۱۴۰۴/۲/۵ |
| `D MMMM YYYY` | <bdi dir="rtl">۵ اردیبهشت ۱۴۰۴</bdi> |
| `dddd D MMMM YYYY` | <bdi dir="rtl">جمعه ۵ اردیبهشت ۱۴۰۴</bdi> |
| `YYYY-MM-DD HH:mm` | ۱۴۰۴-۰۲-۰۵ ۱۶:۰۷ |
| `YYYY/MM/DD HH:mm:ss` | ۱۴۰۴/۰۲/۰۵ ۱۶:۰۷:۰۹ |
| `YYYY/MM/DD hh:mm a` | ۱۴۰۴/۰۲/۰۵ ۰۴:۰۷ ب ظ |

The default is `YYYY-MM-DD`. Tokens are case-sensitive: `MM` is the month, `mm` is minutes, `HH` uses a 24-hour clock and `hh` uses a 12-hour clock with `a` for the period.

Set **Time picker** to `true` to select and save a time. The saved value uses Gregorian `YYYY-MM-DD` or `YYYY-MM-DD HH:mm:ss` with time enabled, regardless of the display template.
