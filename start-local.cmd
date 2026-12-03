@echo off
rem Starts the Linus Pizza shop locally with WordPress Playground (needs Node.js).
rem Open http://127.0.0.1:9400 when it says "Ready!". Stop with Ctrl+C.
cd /d "%~dp0"
npx -y @wp-playground/cli@latest server --blueprint=playground/blueprint.json --mount=wp-content/themes/linus:/wordpress/wp-content/themes/linus --mount=playground/mu-plugins:/wordpress/wp-content/mu-plugins --port=9400
pause
