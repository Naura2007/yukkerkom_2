# YukKerkom Graph (CodeIgniter 4 + Neo4j Aura)

1. composer create-project codeigniter4/appstarter yukkerkom ; cd yukkerkom
2. Ekstrak zip ini ke root proyek (folder app/ dan public/), pilih "Replace" jika ditanya.
3. cp env .env, lalu salin isi ENV_TAMBAHAN.txt ke .env dan isi NEO4J_PASS.
4. minta ke owner untuk file vendor
5. php spark serve, buka http://localhost:8080
6. Saat relasi graph final: isi Cypher di app/Models/YukModel.php (method bertanda "relasi"), set USE_MOCK=false.
