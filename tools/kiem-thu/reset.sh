#!/bin/bash
# Xóa CSDL thử nghiệm và cài lại từ đầu (chỉ dùng trên máy thử nghiệm).
set -e
cd "$(dirname "$0")/../.."
mysql -uroot -e "DROP DATABASE IF EXISTS xtm; CREATE DATABASE xtm CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; GRANT ALL ON xtm.* TO 'xtm'@'localhost';"
rm -rf storage/tep/[0-9]* storage/tep/tmp uploads/[0-9]*
J=/tmp/xtm-cj.txt; rm -f $J
T=$(curl -s -c $J -b $J http://localhost:8080/install.php | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//')
curl -s -c $J -b $J -X POST http://localhost:8080/install.php --data-urlencode "_csrf=$T" --data-urlencode "ho_ten=Quản trị nền tảng" --data-urlencode "ten_dang_nhap=quantri" --data-urlencode "mat_khau=Admin2026x" --data-urlencode "mat_khau2=Admin2026x" | grep -o 'Hoàn tất' || { echo "Cài đặt lỗi"; exit 1; }
