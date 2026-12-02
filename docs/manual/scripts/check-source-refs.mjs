/**
 * Kiểm tra link tới mã nguồn trong tài liệu
 *
 * Link tới code viết theo một trong hai dạng, bản tiếng Anh dùng "search for" thay "tìm":
 * - [src/index.php](https://github.com/nukeviet/nukeviet/blob/nukeviet5.0/src/index.php), tìm `dấu mốc`
 * - [`dấu mốc`](https://github.com/nukeviet/nukeviet/blob/nukeviet5.0/src/index.php)
 * Dấu mốc là một đoạn có thật trong file (comment, tên hàm, tên hook...), không bắt buộc.
 *
 * Báo lỗi khi:
 * - Link gắn số dòng #L..., số dòng lệch ngay khi code thay đổi
 * - File được link không còn trong repo
 * - Dấu mốc không còn trong file
 *
 * Bỏ qua trang sinh tự động từ mã nguồn (có <!-- generated:), các trang này sinh lại mỗi lần build.
 * Có lỗi thì thoát với mã 1. Chạy trong GitHub Actions thì in theo định dạng annotation ::error
 */

import { execFileSync } from 'node:child_process'
import { existsSync, readdirSync, readFileSync } from 'node:fs'
import { join, relative, sep } from 'node:path'
import { fileURLToPath } from 'node:url'

const root = fileURLToPath(new URL('..', import.meta.url))
const repoRoot = join(root, '..', '..')
const skipDirs = new Set(['node_modules', 'public', 'scripts', 'tools', '.vitepress'])
const isCi = process.env.GITHUB_ACTIONS === 'true'

// Nhóm 1: chữ của link, nhóm 2: đường dẫn file trong repo, nhóm 3: phần #... nếu có
const linkPattern = /\[([^\]]*)\]\(https:\/\/github\.com\/nukeviet\/nukeviet\/blob\/[^/)\s]+\/([^)#\s]+)(#[^)\s]*)?\)/g
// Dấu mốc ngay sau link: ", tìm `...`" hoặc " (tìm `...`)"
const markerAfter = /^(?:,| \() ?(?:tìm|search for) `([^`]+)`/

/**
 * Liệt kê file .md viết tay, đường dẫn tương đối so với root, dùng dấu /
 */
function listPages(dir) {
    const pages = []
    for (const entry of readdirSync(dir, { withFileTypes: true })) {
        const full = join(dir, entry.name)
        if (entry.isDirectory()) {
            if (skipDirs.has(entry.name)) {
                continue
            }
            pages.push(...listPages(full))
        } else if (entry.name.endsWith('.md')) {
            const content = readFileSync(full, 'utf8')
            if (!content.includes('<!-- generated:')) {
                pages.push(relative(root, full).split(sep).join('/'))
            }
        }
    }
    return pages
}

const prefix = execFileSync('git', ['rev-parse', '--show-prefix'], { cwd: root, encoding: 'utf8' }).trim()
const sourceCache = new Map()
let errors = 0

/**
 * Nội dung file trong repo, null nếu không tồn tại
 */
function readSource(path) {
    if (!sourceCache.has(path)) {
        const full = join(repoRoot, path)
        sourceCache.set(path, existsSync(full) ? readFileSync(full, 'utf8') : null)
    }
    return sourceCache.get(path)
}

function error(rel, line, message) {
    errors++
    if (isCi) {
        console.log(`::error file=${prefix}${rel},line=${line}::${message}`)
    } else {
        console.log(`[lỗi] ${rel}:${line}: ${message}`)
    }
}

for (const rel of listPages(root)) {
    const lines = readFileSync(join(root, rel), 'utf8').split('\n')
    let inCode = false

    lines.forEach((text, index) => {
        if (/^\s*(```|~~~)/.test(text)) {
            inCode = !inCode
            return
        }
        if (inCode) {
            return
        }

        for (const match of text.matchAll(linkPattern)) {
            const [whole, label, path, anchor] = match
            const lineNo = index + 1

            if (anchor && /^#L\d+/.test(anchor)) {
                error(rel, lineNo, `Link ${path}${anchor} gắn số dòng, thay bằng link file kèm dấu mốc`)
            }

            const source = readSource(path)
            if (source === null) {
                error(rel, lineNo, `File ${path} không còn trong repo`)
                continue
            }

            let marker = null
            const labelMarker = /^`([^`]+)`$/.exec(label)
            if (labelMarker) {
                marker = labelMarker[1]
            } else {
                const after = markerAfter.exec(text.slice(match.index + whole.length))
                if (after) {
                    marker = after[1]
                }
            }
            if (marker !== null && !source.includes(marker)) {
                error(rel, lineNo, `Không tìm thấy "${marker}" trong ${path}`)
            }
        }
    })
}

console.log(errors === 0 ? 'Link tới mã nguồn hợp lệ.' : `Có ${errors} lỗi link tới mã nguồn.`)
process.exit(errors === 0 ? 0 : 1)
