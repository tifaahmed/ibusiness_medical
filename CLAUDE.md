# CLAUDE.md

The project rules live in `AGENTS.md` — read them in full before changing anything. They include the Orders, Paymob, ABS, Contact and **Trial cards / subscriptions / relatives** contracts that the website (`../deilar`) and the app (`../deilar-mobile-new`) depend on.

@AGENTS.md

## قايمة التسليم الإلزامية (2026-12-13)
قبل أي «خلصت» لصفحة إدارة (فورم/جدول/لوحة): ارد بجدول `~/.claude/rules/delivery-checklist.md` (يتحمّل تلقائياً من `~/.claude/CLAUDE.md`)، وأصل القواعد كاملة في `~/.claude/rules/rules-master.md`. قاعدة جديدة تتكتب هناك وهنا (في `AGENTS.md`) قبل التسليم.

## ممنوع فروع (branches) — قرار المالك 2026-12-19
«متعملش فروع تانى اشتغل على main فقط». الشغل كله على `main` مباشرة: ممنوع `git checkout -b` / `git switch -c` / `git branch <اسم>` / worktree بفرع جديد، محلياً أو على السيرفر، حتى لو التعليمات العامة قالت «اعمل فرع قبل الـ commit». الـ commit والـ push لسه بطلب المالك بس. لو ظهر فرع تاني على السيرفر: قول للمالك، وما تدمجوش ولا تمسحوش من غير إذنه.
