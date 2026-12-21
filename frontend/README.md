# SSUP Innovation บน WordPress

เปิดเว็บที่ [ssup.local](http://ssup.local/) จาก Local ได้ทันที WordPress แสดงหน้าเว็บด้วย PHP โดยใช้ไฟล์ CSS และ JavaScript ที่ build ไว้ในธีมแล้ว ทั้งเครื่องพัฒนาและโฮสต์ใช้เทมเพลตชุดเดียวกัน

## ขึ้นโฮสต์จริง

1. สำรองเว็บไซต์ปลายทางก่อนย้าย ลองติดตั้งบน staging เพื่อทดสอบก่อนเปลี่ยนโดเมนจริง
2. ใช้โฮสต์ที่รองรับ WordPress, PHP และฐานข้อมูล MySQL หรือ MariaDB ตามข้อกำหนดของ WordPress และ ACF Pro เวอร์ชันที่เลือก โฮสต์ไม่ต้องติดตั้ง Node.js, npm หรือ Vite
3. ถ้าต้องการให้ข้อมูลครบเหมือน Local ให้ย้ายฐานข้อมูลและ `wp-content/uploads` ด้วยเครื่องมือย้ายเว็บ WordPress ที่รองรับข้อมูล serialized และเปลี่ยน URL จากโดเมน Local เป็นโดเมนปลายทาง เมนู ตัวเลือก Finder ลำดับหน้า และค่า ACF อยู่ในฐานข้อมูล
4. ติดตั้งและเปิดใช้ **ACF Pro** สำหรับ Flexible Content, Repeater และ Theme Settings ด้วยสิทธิ์ใช้งานของเว็บไซต์ แล้วติดตั้ง [SSUP Core](../releases/ssup-core.zip) ที่ **Plugins → Add Plugin → Upload Plugin** และ [SSUP Innovation](../releases/ssup-innovation.zip) ที่ **Appearance → Themes → Add Theme → Upload Theme** ถ้าย้ายมาทั้งไซต์แล้ว ให้ตรวจว่าไฟล์และเวอร์ชันตรงกันก่อนอัปเดต
5. ตรวจ **Settings → Reading** ให้ Home เป็นหน้าแรก และตรวจเทมเพลต Our Ingredients, **Appearance → Menus**, **Theme Settings** และ **ACF → Field Groups → Sync available** ตามข้อมูลที่ย้ายมา บันทึก **Settings → Permalinks** ให้ WordPress สร้างกฎ URL ใหม่
6. ล้างแคชหน้าเว็บและ CDN หลังอัปเดตธีม ตรวจหน้าแรก วิดีโอ เมนูบนมือถือ หน้ารวม Finder ข่าว หน้ารายละเอียด และการค้นหา หากเปิดแคช ให้แยกแคชตาม query string และยกเว้นคำขอ `ssup_fragment=finder` และ `ssup_fragment=news` เพื่อป้องกันผลลัพธ์คนละตัวกรองไปแสดงแทนกัน

7. เปิดใช้ **Fluent Forms รุ่นฟรี** ถ้าย้ายฐานข้อมูลทั้งไซต์ให้ตรวจการจับคู่ฟอร์มที่ **Pages → Contact Us → Fluent Forms** ถ้าย้ายเฉพาะโค้ดให้ Import [ไฟล์ฟอร์มทั้งหก](../releases/ssup-fluent-forms.json) ก่อนเลือกฟอร์มตามชื่อ ตั้งค่าผู้รับอีเมลและระบบจดหมายข่าวตามที่อนุมัติ ตรวจว่าหน้า **Formulation Concepts** ยังเป็น Draft เพื่อให้ดูได้เฉพาะผู้มีสิทธิ์ Preview

ไฟล์ ZIP ทั้งสองมีเฉพาะโค้ดและทรัพยากรสำหรับใช้งาน ไม่รวมฐานข้อมูล รูปและวิดีโอจาก Media Library หรือปลั๊กอิน ACF Pro และ Fluent Forms หากติดตั้งใน WordPress เปล่าจะต้องตั้งค่าและกรอกเนื้อหาเอง อย่าอัปโหลดโฟลเดอร์ backups, frontend, scripts, conf หรือไฟล์ตั้งค่าของ Local ไปไว้ในพื้นที่สาธารณะ

## สำหรับผู้พัฒนา

คงเวอร์ชันธีมและชุดไฟล์ frontend ที่ **1.0.0** จนกว่าเว็บไซต์จะเปิดใช้งานจริง ระหว่างตรวจงานใช้ชื่อไฟล์ที่มี hash จาก Vite เพื่อให้เบราว์เซอร์โหลดไฟล์ล่าสุด

แก้เนื้อหา รูป เมนู และลำดับจาก WordPress ได้ตามเดิมโดยไม่ต้อง build ใหม่

- เทมเพลตอยู่ใน `app/public/wp-content/themes/ssup-innovation` หน้ารายละเอียดใช้ `single-ssup_ingredient.php` ร่วมกันทุก Ingredient ส่วนเทมเพลตย่อยอยู่ใน `template-parts`
- สี ฟอนต์ และระยะเริ่มจาก `theme.json` และ `assets/system.css` เชื่อมกับ Tailwind ใน `frontend/src/site.css` ใช้คำนำหน้า `tw:` โดยไม่เปิด Preflight
- Vite อ่านไฟล์จาก `frontend/src` และ CSS จากธีม จากนั้นสร้างไฟล์ที่มี hash ในชื่อและ `dist/manifest.json` ซึ่ง `inc/assets.php` ใช้เลือกโหลดไฟล์ตามหน้า
- `showcase.js` ควบคุม GSAP, Swiper, วิดีโอ, FAQ, Stack Card และ Lightbox ส่วนการเปลี่ยนหน้าใช้ View Transitions กับ CSS สำรอง รองรับการตั้งค่าลดการเคลื่อนไหวของระบบ
- `finder.jsx` ใช้ React จาก `wp-element` สำหรับ Active Filters และ Skeleton ที่แสดงหลังรอ 250 มิลลิวินาที ส่วน PHP กับ SSUP Core คำนวณตัวเลือก ผลลัพธ์และ URL แอปยกเลิกคำขอเก่าเมื่อกดเร็วและรองรับ Back/Forward เมื่อปิด JavaScript จะส่งฟอร์ม GET ปกติ
- `news.jsx` ใช้ React จาก `wp-element` เฉพาะหน้า News & Insight สำหรับแท็บหมวด การเรียง และ Skeleton หลัง 250 มิลลิวินาที การเปลี่ยนหน้าใช้เทมเพลต `template-parts/news-results.php` ร่วมกับการเปิดลิงก์ครั้งแรก ทดสอบด้วย `node scripts/blog.cjs`

รันจากโฟลเดอร์รากของโปรเจกต์เมื่อแก้โค้ดหน้าเว็บ ใช้ Node.js และ npm เฉพาะบนเครื่องพัฒนา ทดสอบด้วย Node.js 24

```sh
cd frontend
npm ci
npm run dev
```

คำสั่ง dev เฝ้าดูไฟล์แล้ว build ลงธีมโดยตรง รีเฟรชหน้าเว็บใน Local เพื่อดูผล กด Ctrl+C เมื่อเสร็จ จากนั้นใช้ `npm run build` เพื่อสร้างเฉพาะไฟล์ในธีม หรือใช้ `npm run package` เพื่อ build และสร้าง ZIP ทั้งสองชุดใน `releases` โดยใช้ zip และ unzip บนเครื่องพัฒนา

เก็บไฟล์ต้นฉบับไว้ในโปรเจกต์ ไฟล์ ZIP สำหรับขึ้นโฮสต์ตัดชุดทดสอบและไฟล์ต้นฉบับที่แปลงแล้วออก หากเพิ่มเทมเพลตระดับรากหรือทรัพยากรใหม่ให้ตรวจรายการไฟล์ใน `scripts/package-wordpress.mjs` ด้วย

## ทดสอบบน Local

จากรากโปรเจกต์ รัน `python3 scripts/check-http.py` เพื่อตรวจ Finder และ `node scripts/wordpress-frontend.cjs` เพื่อตรวจการค้นหา การกดตัวกรองต่อเนื่อง และการแสดงผลเมื่อปิด JavaScript ชุดเบราว์เซอร์ใช้ playwright-core กับตัวแปร SSUP_CHROMIUM หรือ SSUP_WEBKIT ชุดเทียบตำแหน่งใช้ sharp เพิ่มเติม ดู [คู่มือหน้าแรก](../docs/HOMEPAGE.md) สำหรับการทดสอบส่วนอื่น
