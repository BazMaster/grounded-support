#!/bin/sh
# Checks a running demo from outside, the way a visitor uses it.
set -eu

base="${1:-http://localhost:8140}"

expect() {
    name="$1"; wanted="$2"; shift 2
    reply=$(curl -sS "$@")
    case "$reply" in
        *"$wanted"*) echo "ok   $name" ;;
        *) echo "FAIL $name: no '$wanted' in: $reply"; exit 1 ;;
    esac
}

ask() {
    expect "$1" "$2" -X POST "$base/api/ask" -H 'Content-Type: application/json' -d "{\"question\": \"$3\"}"
}

expect "page" '<div id="app">' "$base/"
expect "status" '"mode":"recorded"' "$base/api/status"
ask "answer" '"outcome":"answer"' 'How long do I have to return an unused pot?'
ask "source of the answer" 'returns#return-window' 'How long do I have to return an unused pot?'
ask "refusal" '"outcome":"refuse"' 'Are there jobs open at Quillmoss right now?'
ask "question without a recording" '"outcome":"not_recorded"' 'Tell me about pots please'
expect "document" 'Validity' "$base/api/documents/gift-cards"
expect "quality report" '"versions"' "$base/api/quality"
expect "MCP tools" 'readOnlyHint' -X POST "$base/mcp" -H 'Content-Type: application/json' \
    -H 'Accept: application/json, text/event-stream' -d '{"jsonrpc":"2.0","id":1,"method":"tools/list","params":{}}'
expect "unknown host is rejected" '400' -o /dev/null -w '%{http_code}' -H 'Host: evil.example' "$base/api/status"
