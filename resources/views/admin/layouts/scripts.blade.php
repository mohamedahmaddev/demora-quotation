<script id="tailwind-config">
    tailwind.config = {
        darkMode: "class",
        theme: {
            extend: {
                "colors": {
                    "blue": {"50":"#faf4e8","100":"#f3e6c8","200":"#e8d3a2","300":"#d9b872","400":"#c9a050","500":"#b8893b","600":"#9a7030","700":"#7d5a28","800":"#6d4c2f","900":"#5a3d24","950":"#3d2916"},
                    "slate": {"50":"#fbf8f2","100":"#f4eee3","200":"#e6dccb","300":"#d3c4ac","400":"#a8977f","500":"#85735f","600":"#6b5a49","700":"#54463a","800":"#3b3027","900":"#2a1d12","950":"#1a110a"},
                    "tertiary-fixed-dim": "#4edea3",
                    "on-secondary-fixed": "#281801",
                    "surface-container-low": "#f7f0e4",
                    "surface-container-high": "#eadfcb",
                    "on-secondary-container": "#765f3d",
                    "on-primary": "#ffffff",
                    "surface-container-lowest": "#ffffff",
                    "secondary-fixed-dim": "#e1c299",
                    "primary-container": "#6d4c2f",
                    "inverse-primary": "#b6c4ff",
                    "primary-fixed-dim": "#b6c4ff",
                    "outline-variant": "#dccbb3",
                    "primary-fixed": "#dce1ff",
                    "on-error": "#ffffff",
                    "outline": "#8c7a66",
                    "surface-tint": "#b8893b",
                    "surface": "#fbf8f2",
                    "on-surface-variant": "#6b5a49",
                    "primary": "#4a3220",
                    "on-primary-container": "#90a8ff",
                    "background": "#fbf8f2",
                    "on-surface": "#2a1d12",
                    "on-tertiary-fixed-variant": "#005236",
                    "tertiary-container": "#004a31",
                    "on-tertiary": "#ffffff",
                    "error": "#ba1a1a",
                    "inverse-on-surface": "#ebf1ff",
                    "surface-bright": "#fffdf9",
                    "on-background": "#2a1d12",
                    "secondary-container": "#fbdbb0",
                    "surface-container-highest": "#d9e3f7",
                    "on-secondary-fixed-variant": "#584324",
                    "on-primary-fixed": "#00164e",
                    "tertiary-fixed": "#6ffbbe",
                    "surface-variant": "#e6dac5",
                    "on-error-container": "#93000a",
                    "surface-dim": "#d0daef",
                    "secondary-fixed": "#feddb3",
                    "on-primary-fixed-variant": "#264191",
                    "tertiary": "#00311f",
                    "error-container": "#ffdad6",
                    "surface-container": "#f1e8d8",
                    "inverse-surface": "#273140",
                    "on-tertiary-container": "#27c38a",
                    "secondary": "#b8893b",
                    "on-tertiary-fixed": "#002113",
                    "on-secondary": "#ffffff"
                },
                "borderRadius": {
                    "DEFAULT": "0.125rem",
                    "lg": "0.25rem",
                    "xl": "0.5rem",
                    "full": "0.75rem"
                },
                "spacing": {
                    "container-max": "1440px",
                    "stack-lg": "24px",
                    "margin-mobile": "16px",
                    "base": "8px",
                    "stack-sm": "4px",
                    "stack-md": "12px",
                    "gutter": "24px",
                    "margin-desktop": "40px"
                },
                "fontFamily": {
                    "title-lg": ["Inter","Cairo","sans-serif"],
                    "label-md": ["Inter","Cairo","sans-serif"],
                    "display-lg": ["Inter","Cairo","sans-serif"],
                    "headline-lg": ["Inter","Cairo","sans-serif"],
                    "body-lg": ["Inter","Cairo","sans-serif"],
                    "body-md": ["Inter","Cairo","sans-serif"],
                    "headline-md": ["Inter","Cairo","sans-serif"],
                    "headline-lg-mobile": ["Inter","Cairo","sans-serif"]
                },
                "fontSize": {
                    "title-lg": ["20px", {
                        "lineHeight": "28px",
                        "fontWeight": "500"
                    }],
                    "label-md": ["12px", {
                        "lineHeight": "16px",
                        "letterSpacing": "0.05em",
                        "fontWeight": "600"
                    }],
                    "display-lg": ["48px", {
                        "lineHeight": "56px",
                        "letterSpacing": "-0.02em",
                        "fontWeight": "700"
                    }],
                    "headline-lg": ["32px", {
                        "lineHeight": "40px",
                        "letterSpacing": "-0.01em",
                        "fontWeight": "600"
                    }],
                    "body-lg": ["16px", {
                        "lineHeight": "24px",
                        "fontWeight": "400"
                    }],
                    "body-md": ["14px", {
                        "lineHeight": "20px",
                        "fontWeight": "400"
                    }],
                    "headline-md": ["24px", {
                        "lineHeight": "32px",
                        "fontWeight": "600"
                    }],
                    "headline-lg-mobile": ["28px", {
                        "lineHeight": "36px",
                        "fontWeight": "600"
                    }]
                }
            }
        }
    }

</script>

@if (session()->has('success') || session()->has('error') || session()->has('warning') || session()->has('info') || $errors->any())
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof toastr === 'undefined') {
                return;
            }

            @foreach (['success', 'error', 'warning', 'info'] as $type)
                @if (session($type))
                    toastr.{{ $type }}(@json(session($type)));
                @endif
            @endforeach

            @foreach ($errors->all() as $error)
                toastr.error(@json($error));
            @endforeach
        });
    </script>
@endif
