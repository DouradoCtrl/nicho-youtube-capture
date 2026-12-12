# Nicho YouTube Capture

Aplicação web local (sem autenticação) para descoberta de nichos, identificação de vídeos outliers e análise de concorrentes no YouTube utilizando a YouTube Data API v3 com cache persistente em SQLite para economizar cota diária.

## Funcionalidades

- **Descobrir (`/discover`)**: mineração de nichos sem palavra-chave por mercado (`US` ou `BR`), 6 estilos virais pré-configurados (*Explicações e Análises*, *Resumos e Recaps*, *Histórias e Mistérios*, *Curiosidades e Listas*, *Documentários*, *Guias e Tutoriais*), período (`7`, `14` ou `30` dias) e formato (`Longos > 3 min`, `Shorts <= 3 min`, `Todos`). Inclui filtros locais sem gasto de cota por idade do canal, máximo de inscritos e outliers, selo `Novo · Xm` para canais com menos de 12 meses e botão `Investigar Nicho` para abrir o tema pré-preenchido no explorador.
- **Explorar Nichos (`/`)**: pesquisa por palavra-chave em PT-BR com tradução automática editável para inglês, comparativo de demanda Brasil vs. Gringo, cálculo de Opportunity Score, destaque de outliers (`views/inscritos >= 2x`), selo de canal novo e filtros por período (até 180 dias) e formato.
- **Nichos Salvos (`/niches`)**: acompanhamento de nichos persistidos no SQLite com abertura instantânea (0 cota), atualização manual sob demanda e exclusão com modal de dupla confirmação.
- **Concorrentes (`/competitors`)**: busca rápida de canais (`Ctrl+K`) por `@handle`, handle sem `@`, URL, ID ou nome; organização por tags de nicho; modal de Ranking de Similares (`Global`, `US`, `BR`) persistido em SQLite; e remoção com dupla confirmação.
- **Raio-X do Concorrente (`/competitors/{channel}`)**: frequência semanal de postagem, distribuição por dia da semana e horário convertidos para Brasília (`America/Sao_Paulo`), vídeos de maior desempenho, anotações pessoais e card com posição no ranking.
- **Gestão de Cota e Tema**: medidor local de consumo diário da API (`10.000` unidades/dia) e alternância entre Light Mode e Deep Dark Mode.

## Galeria

### Descobrir (Radar de Garimpo)
![Descobrir](galeria/01-descobrir.png)

### Explorar Nichos
![Explorar Nichos](galeria/02-explorar-nichos.png)

### Nichos Salvos
![Nichos Salvos](galeria/03-nichos-salvos.png)

### Concorrentes Favoritos
![Concorrentes](galeria/04-concorrentes.png)

### Raio-X do Concorrente
![Raio-X do Concorrente](galeria/05-raio-x-concorrente.png)

### Ranking de Similares
![Ranking de Similares](galeria/06-ranking-similares.png)

## Stack e Arquitetura

- **Backend**: PHP 8.5, Laravel 13, Livewire 4, SQLite
- **Frontend**: Tailwind CSS 4, Vite, componentes Blade reutilizáveis (`resources/views/components/ui/` e `components/features/`)
- **Integrações**: YouTube Data API v3 (`YOUTUBE_API_KEY` via `.env`) e tradução PT-BR para EN com cache local
- **Arquitetura**: organização em camadas orientada por domínio (`Controller/Livewire -> Service -> Repository -> Model`)
- **Qualidade**: Pest 5 (`:memory:` SQLite + `Http::fake()`), Larastan nível 7 e Laravel Pint

## Instalação e Execução Local

```bash
cd laravel-app
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Configure sua chave da YouTube Data API v3 em `laravel-app/.env`:

```env
YOUTUBE_API_KEY=sua_chave_aqui
```

Crie o banco SQLite, rode as migrations, compile os assets e inicie o servidor:

```bash
touch database/database.sqlite
php artisan migrate
npm run build
php artisan serve
```

Acesse `http://localhost:8000` (ou a porta configurada no `php artisan serve`).

## Testes e Verificação

```bash
cd laravel-app
php artisan test
vendor/bin/phpstan analyse --memory-limit=512M
vendor/bin/pint --test
```
