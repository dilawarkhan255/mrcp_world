/** @type {import('tailwindcss').Config} */
export default {
    // dark: applies under html.dark, except inside .force-light (the public pages stay light, demo included).
    darkMode: ['variant', '&:is(.dark *):not(.force-light, .force-light *)'],
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.{vue,js,ts,jsx,tsx}',
    ],
    theme: {
        extend: {
            fontFamily: {
                // One face for the whole product (student app, landing, admin): Inter, loaded in app.blade.php.
                sans: ['Inter', 'system-ui', '-apple-system', '"Segoe UI"', 'Roboto', 'sans-serif'],
                heading: ['Inter', 'system-ui', '-apple-system', '"Segoe UI"', 'Roboto', 'sans-serif'],
            },
            borderRadius: {
                lg: 'var(--radius)',
                md: 'calc(var(--radius) - 2px)',
                sm: 'calc(var(--radius) - 4px)',
                card: 'var(--radius-card)',
                control: 'var(--radius-control)',
            },
            colors: {
                ink: 'var(--ink)',
                teal: 'var(--teal)',
                'dark-teal': 'var(--dark-teal)',
                'light-teal': 'var(--light-teal)',
                amber: 'var(--amber)',
                'amber-soft': 'var(--amber-soft)',
                surface: 'var(--surface)',
                'muted-strong': 'var(--muted-strong)',
                'muted-soft': 'var(--muted-soft)',
                track: 'var(--track)',
                background: 'hsl(var(--background))',
                foreground: 'hsl(var(--foreground))',
                card: {
                    DEFAULT: 'hsl(var(--card))',
                    foreground: 'hsl(var(--card-foreground))',
                },
                popover: {
                    DEFAULT: 'hsl(var(--popover))',
                    foreground: 'hsl(var(--popover-foreground))',
                },
                primary: {
                    DEFAULT: 'hsl(var(--primary))',
                    foreground: 'hsl(var(--primary-foreground))',
                },
                secondary: {
                    DEFAULT: 'hsl(var(--secondary))',
                    foreground: 'hsl(var(--secondary-foreground))',
                },
                muted: {
                    DEFAULT: 'hsl(var(--muted))',
                    foreground: 'hsl(var(--muted-foreground))',
                },
                accent: {
                    DEFAULT: 'hsl(var(--accent))',
                    foreground: 'hsl(var(--accent-foreground))',
                },
                destructive: {
                    DEFAULT: 'hsl(var(--destructive))',
                    foreground: 'hsl(var(--destructive-foreground))',
                },
                success: {
                    DEFAULT: 'hsl(var(--success))',
                    soft: 'hsl(var(--success-soft))',
                    foreground: 'hsl(var(--success-foreground))',
                },
                danger: {
                    DEFAULT: 'hsl(var(--danger))',
                    soft: 'hsl(var(--danger-soft))',
                    foreground: 'hsl(var(--danger-foreground))',
                },
                warning: {
                    DEFAULT: 'hsl(var(--warning))',
                    soft: 'hsl(var(--warning-soft))',
                    foreground: 'hsl(var(--warning-foreground))',
                },
                'surface-2': 'hsl(var(--surface-2))',
                'text-secondary': 'hsl(var(--text-secondary))',
                'text-muted': 'hsl(var(--text-muted))',
                'primary-hover': 'hsl(var(--primary-hover))',
                border: 'hsl(var(--border))',
                input: 'hsl(var(--input))',
                ring: 'hsl(var(--ring))',
                chart: {
                    1: 'hsl(var(--chart-1))',
                    2: 'hsl(var(--chart-2))',
                    3: 'hsl(var(--chart-3))',
                    4: 'hsl(var(--chart-4))',
                    5: 'hsl(var(--chart-5))',
                },
                sidebar: {
                    DEFAULT: 'hsl(var(--sidebar-background))',
                    foreground: 'hsl(var(--sidebar-foreground))',
                    primary: 'hsl(var(--sidebar-primary))',
                    'primary-foreground': 'hsl(var(--sidebar-primary-foreground))',
                    accent: 'hsl(var(--sidebar-accent))',
                    'accent-foreground': 'hsl(var(--sidebar-accent-foreground))',
                    border: 'hsl(var(--sidebar-border))',
                    ring: 'hsl(var(--sidebar-ring))',
                },
            },
        },
    },
    plugins: [require('tailwindcss-animate')],
};
