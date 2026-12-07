# Текущий сайт madagatc.ru — фактические URL (обход 07.12.2026)

Движок: 1С-Битрикс (шаблон `/local/templates/madagatc/`, файлы `/upload/iblock/...`).
Основной хост отдаёт `https://www.madagatc.ru/`, в robots.txt указан `Host: madagatc.ru`.
`sitemap.xml` — **404** (в robots.txt ссылка на него есть). Обход сделан по ссылкам разделов с пагинацией.
Яндекс Метрика на текущем сайте: счётчик **30249687**.

## Разделы (совпадают с ТЗ, раздел 4)

| URL | Статус |
|---|---|
| `/` | 200 |
| `/shops/`, `/shops/{slug}/` | 200, 89 карточек |
| `/restaurants/`, `/restaurants/{slug}/` | 200, 12 карточек |
| `/entertainment/`, `/entertainment/{slug}/` | 200, 4 карточки |
| `/services/`, `/services/{slug}/` | 200, 5 карточек |
| `/promotions/`, `/promotions/{slug}/` | 200, 17 карточек (включая прошедшие) |
| `/events/`, `/events/{slug}/` | 200, 137 карточек |
| `/tenant/` | 200 (галерея `/tenant/u1.jpg … u13.jpg`) |
| `/contacts/` | 200 |
| `/search/?q=` | 200 |
| `/shops/search/?q=` | 200 — отдельный поиск по магазинам → **301 на `/search/`** |
| `/privacy/` | 404 — страницы политики сейчас нет, создаём новую |

Расхождений с таблицей ТЗ нет — 301 нужны только для служебных адресов Битрикса:
- `/shops/search/` → `/search/` (с сохранением `q`);
- `*/index.php` → тот же путь без `index.php`;
- старые параметры фильтра (`set_filter`, `arrFilter_pf[...]`, `PAGEN_1`) → новые GET-параметры (`floor`, `cat`, `sort`, `page`); старый `PAGEN_1=N` поддержать как синоним `page=N`;
- `/tenant/uN.jpg` — перенести файлы в галерею «Арендаторам», старые пути отдавать 301 на новые картинки.

## Логика, которую сохраняем
- **Карточка в каталоге:** «N этаж · Место X», название, ссылки «Акции» и «Показать на схеме».
- **Фильтр каталога:** тематика (категории), этаж (1, 2, 3, 4, Уличный парк), сортировка: А–Я, Я–А, по этажам ↑/↓. В ТЗ указано «новые» — оставляем все пять вариантов.
- **Карточка арендатора:** этаж, «Посмотреть на карте ТРЦ», «Акции», телефон, часы **по дням недели** (Пн–Вс), сайт, описание, логотип и фото.
- **Акция:** «Организатор» (арендатор), даты «1 декабря – 31 декабря», блок «Другие акции». Сейчас прошедшие акции открываются по прямой ссылке — по ТЗ делаем 301 на `/promotions/`.
- **Мероприятие:** «Дата события», ссылка «Правила акции», «Другие новости», форма «Записаться на лотерею».
- **Формы:** «Задайте нам вопрос» (во всех внутренних страницах) + согласие на ПДн.
- **Внешние ссылки:** reklamatc.ru, madagascarkino.ru/cheboksary, vk.com/madagascartc, t.me/madagatc, dzen.ru/madagatc; телефоны 8 (8352) 24-24-30 и 24-24-33; info@madagatc.ru.

## Тематики магазинов (текущие)
Автотовары, Ювелирный салон, Сотовая связь, Товары для дома, Деньги и финансы, Интернет провайдер, Косметика, Мужская одежда, Часы и аксессуары, Оптика, Услуги ремонта, Аптека, Алкоголь, Обувь, Подарки и сувениры, Техника и электроника, Кассы, Продукты, Мебель, Нижнее белье, Кожгалантерея, Салон красоты, Игрушки, Бижутерия, Книги, Парфюмерия, Туристическое агентство, Женская одежда, Цветы, Фейерверки, Аксессуары для телефонов, Пункт доставки, Лотереи, Детская одежда, Студия загара.

## Слаги

### /shops/ (89)
acoola alltime almaz-kholding appel-store askona avto-tsifra aykom-servis baden beverly-hills bilayn buratino21 casio chitay-gorod chudo-detki colin-s color-me-black cozy-home crockid cropp-town danel-klein demix dr-optik ekhpert ekonika elis familia fanagoria feniks fujian funday gamma-d-oro gibbon gipfel gloria-jeans granat henderson hit-toys house imennye-lozhki imperiya-sumok iqos joye-shop kalyannaya-lavka karat kari katrin leonardo lovi-buket3383 magazin-igrushek-maguss magnit megafon mir-zolota mohito monro mts nashe-serebro ninel o-juvi ostin parabellum parfyumernyy-butik-rafam pedant-ru pokupilla pur-pur reserved rigla riv-gosh s-parfum-cosmetics salon-nizhnego-belya-nyuans serginnetti sinsay skarabey smarthub sokolov stoloto tele2 ti tom-farr top-top trend-shoes tsvety-flora-lab21 tvoya-shapka-tut tvoye ulybki yakhont-yuvelirnyy-diskont yakhont yves-rocher zielinski-rozen zolla

### /restaurants/ (12)
burger-king chyesushi-rf coffe-like-4-etazh coffe-like domashnie-tortiki don-donuts fresh-bar il-sush-ka kafe-varenik restoran-khinkali sushi-market tea-funny

### /entertainment/ (4)
razgon tri-pingvina veselyy-gorodok vr-razgon

### /services/ (5)
apteka-rigla atele-granat avtomoyka-s-class stoloto yamoguchiy

### /promotions/ (17)
-15-na-pervyy-zakaz-v-prilozhenii 1-1-3 1-1-32 1-1-33 3-1-v-podarok ekonika-novogodnyaya-kollektsiya ekskursiya-istoriya-kinematografa osennyaya-kollektsiya-ekonika-premium podarki-za-pokupku-ot-2000-rub podarok-k-pervomu-zakazu-ot-il-sush-ka rybnyy-vtornik siyanie-rozhdaet-chudesa skidka-15-na-biznes-lanch skidki-pensioneram vechernie-skidki vygodno-svezho-sochno zakazat-vkusnoe-prosto

### /events/ (137)
13-let-madagaskar 19-20-21-sentyabrya-grandioznyy-prazdnik-v-chest-dnya-rozhdeniya-aktivnogo-parka-razgon 23-fevralya- 23-fevralya 5-oktyabrya-v-15-00-krio-shou-s-lady-ice 8-marta 9-maya afisha-nedeli-06-12-iyulya afro-kholi-fest akademiya-skazochnykh-geroev alisa-v-strane-chudes alle-ap ansambl-sluzhu-otechestvu arbuznaya-vecherinka arbuznik art-festival avan-party-2023 baba-yaga bal-printsess blits-igra celebrity-party chellendzh-vecherinka den-dobra-i-uvazheniya den-molodyezhi den-rozhdeniya-deda-moroza den-rozhdeniya-deda-moroza2 den-rozhdeniya-madagaskar den-rozhdeniya-trts-madagaskar den-rozhdeniya den-rozhdenya-kiber-siti den-rozhdenya-madagaskar den-semi-lyubvi-i-vernosti den-studenta- den-studenta den-svyatogo-valentina den-tantsa dlya-milykh-mam family-fest ferma-pati feshn-art-pati festival-krasok-2023 festival-krasok-jule2022 festival-prazdnikov-razgon final-tsirkovoy-akademii fleshmob-pesni-nashey-strany geymer-pati grinch-pokhititel-novogo-goda iv-otkrytyy-festival-konkurs-tvorchestva-detey-doshkolnogo-vozrasta-vau-detki japanese-auto-bustle k-pop-party kanikuly kholodnye-priklyucheniya khuliganskaya-vecherinka kinovecher-v-razgon klassika-na-bis klassnyy-den kod-pervogo-sentyabrya-operatsiya-uchebnyy-god- konkurs-risunkov-mama-papa-ya-schastlivaya-semya konkurs-vau-detki-2024 konkurs-vau-detki kosmicheskaya-vecherinka krio-kukhnya kurs-molodogo-boytsa kvest-kilometry-shopinga labubu-predstavlenie mama-pati marafon-osennikh-sobytiy-v-trts-madagaskar maslenitsa-v-trts-madagaskar maslenitsa maslennitsa master-klassy-14-fevralya master-klassy-16-aprelya master-klassy-23-fevralya master-klassy-ot-obedineniya-bibliotek mem-pati mezhdunarodnyy-den-nastolnykh-igr mir-akulenka morskoe-puteshestvie nashestvie-dinozavrov nauchnoe-shou-s-professorom-znaykoy ne-igry-vsye-serezno ne-igry novogodnie-kanikuly novogodnie-prodelki-baby-yagi novogodniy-kvest-priklyuchenie novogodniy-rozygrysh-podarkov novyy-god-nachinaetsya-v-madagaskare osennie-zabavy pervoklassnik-2023 piratskaya-vecherinka piratskiy-shtorm pizhamnaya-vecherinka pizhamnaya-vecherinka2 podarki-dlya-tekh-kto-s-nami poisk-piratskikh-sokrovishch polevaya-kukhnya pozdravlyaem-vas-s-dnyem-goroda-cheboksary prazdnichnyy-gala-kontsert-vau-detki2 priglashaem-na-zimniy-prazdnik provedi-noyabr-s-nami put-pobedy repetitsiya-novogo-goda romantichnye-mimy-lya-i-mur rozovye-mechty samyy-detskiy-den semeynyy-festival-dvorovykh-igr semeynyy-shakhmatnyy-turnir shakhmatnyy-turnir shkola-yunykh-blogerov shkolnyy-perepolokh shou-fokus-pokus shou-kaskadyerov shou-molekulyarnoy-kukhni shou-mylnykh-puzyrey snezhnye-zanosy solnechnaya-diskoteka-s-miki-i-mini strashnaya-vecherinka summer-collection-2024 tesla-shou tsirk-tsirk tsirkovaya-akademiya turnir-po-mas-restlingu turnir-po-shakhmatam tykvennaya-vecherinka tykvennyy-perepolokh-tresh-pati ugaday-igru-kibersport-i-blogestvo uroki-zelevareniya v-preddverii-novogo-goda vau-detki vecher-dzhaza vecher-na-volne-lyubvi vecher-vse-o-muzhchinakh veteranskiy-turnir volshebstvo-puzyrey vykhodnye-v-madagaskar zhenskiy-turnir-po-shakhmatam-sozvezdie-kaisy zimnyaya-skazka-v-madagaskare
