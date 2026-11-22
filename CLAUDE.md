# Claude Code rules

Aturan utama proyek ada di `AGENTS.md`. File ini berisi aturan khusus untuk Claude Code.

## Larangan Git & GitHub (khusus Claude Code, mengalahkan AGENTS.md bagian 2.G)

- Jangan pernah menjalankan perintah git apa pun: `git commit`, `git push`, `git add`, `git pull`, `git status`, `git log`, `git diff`, `git show`, `git checkout`, `git reset`, `git stash`, dan perintah git lainnya, termasuk yang hanya membaca.
- Jangan pernah memakai `gh` (GitHub CLI) atau menyentuh GitHub dengan cara apa pun (membuat PR, issue, komentar, rilis, dan sebagainya).
- Jangan membaca atau mengubah isi folder `.git`.
- Aturan "wajib commit & push" di AGENTS.md bagian 2.G TIDAK berlaku untuk Claude Code. Semua urusan git dan GitHub dikerjakan oleh pengguna sendiri. Setelah menyelesaikan pekerjaan, cukup sebutkan file apa saja yang berubah.

## Hemat penggunaan

- Never read `~\.claude\projects\c--xampp-htdocs-parkspot\7eed2a83-b18f-4aed-844a-9bf549685198\tool-results\bpfmfsutw.txt` whole. Search it with Grep, or Read only the lines you need (offset/limit).
- When editing a .docx: check results with a text search of the PDF first. Render only the changed pages at low dpi. Never view full-document contact sheets after every fix.
