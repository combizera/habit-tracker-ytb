# Habit Tracker

App de hábitos em Laravel, Blade e Tailwind, com JavaScript puro. Como instalar, testar e publicar está no `README.md`.

## Princípios
- O foco é o MVP: resolver o básico da web, depois criar a API e só então o app iOS, em outro repositório.
- Continuar com Blade e JavaScript pequeno. Não trocar por Vue ou React.
- A API fica neste projeto e usa as mesmas regras do site.

## UX
Toda interação precisa ter uma boa UX, mesmo quando a tarefa não pede. Antes de entregar, usar a tela como uma pessoa usaria, no desktop e no celular.

- **Diálogos:** usar o componente `confirm-dialog`. Fecham no "Cancelar", no Esc e ao clicar fora. Abrem sem nenhum botão destacado e, ao fechar, devolvem o foco a quem abriu.
- **Ações destrutivas:** sempre pedir confirmação, dizendo o que será perdido.
- **Ações frequentes:** resposta na hora, sem recarregar a página.
- **Área de clique:** o item inteiro é clicável, não só o checkbox ou o ícone.
- **Teclado e leitor de tela:** tudo funciona pelo teclado, e botões só com ícone têm `aria-label`.
- **Textos longos:** não podem estourar o layout. Conferir em 375px.
- **Visual:** manter a identidade atual, com laranja, borda preta e sombra dura (`habit-shadow-lg`, `habit-btn`).

## Fluxo de trabalho
- `main` é a produção. Os PRs vão para a `develop`, e as melhorias sobem juntas em um PR da `develop` para a `main`, para gastar menos deploys.
- O GitHub só fecha issues em PRs para a `main`: listar os `Closes #n` nesse PR final.
- Commits em inglês, no padrão Conventional Commits, só com a linha de assunto e sem coautor.
- PRs com título `[FEAT] ...` ou `[FIX] ...` em inglês e descrição em português, com `## Resumo` e, se preciso, `## Deploy`.
- Ao abrir um PR, rodar a branch localmente com um banco descartável e o seeder, e abrir a tela alterada no navegador. O usuário do seeder está em `database/seeders/UserSeeder.php`.
