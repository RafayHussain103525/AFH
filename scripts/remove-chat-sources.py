"""Remove the 'From our records' sources box from the chat widget script."""
import pathlib

start_marker = "            if (sources.length) {"
end_marker = '              scrollDown();\n            }\n'
alt_end = '              scrollDown();\r\n            }\r\n'

for rel in ("laravel/public/js/site.js", "public/js/site.js"):
    p = pathlib.Path(rel)
    s = p.read_text(encoding="utf-8")
    i = s.index(start_marker)
    # find the end of the if-block
    for end in (end_marker, alt_end):
        j = s.find(end, i)
        if j != -1:
            j += len(end)
            break
    else:
        raise SystemExit("end marker not found in " + rel)
    s = s[:i] + s[j:]
    p.write_text(s, encoding="utf-8", newline="")
    print("patched", rel, "removed", j - i, "chars")
