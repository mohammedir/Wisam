#!/usr/bin/env bash
# نسخة احتياطية يومية لقاعدة البيانات، وتُحذف النسخ الأقدم من 30 يوماً.
# بيانات الدخول تُقرأ من ~/.my.cnf حتى لا تُكتب كلمة المرور هنا.
set -euo pipefail
DB="${1:-wisam}"; DIR="${2:-$HOME/wisam-backups}"
mkdir -p "$DIR"; chmod 700 "$DIR"
mysqldump --single-transaction "$DB" | gzip > "$DIR/$DB-$(date +%F).sql.gz"
find "$DIR" -name "$DB-*.sql.gz" -mtime +30 -delete
