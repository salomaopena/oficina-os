# Checklist para revisar código que não foi você que escreveu

Vale para o código de uma IA, de um colega, ou o seu de três meses atrás.
Nenhuma pergunta aqui depende de gostar do estilo: todas procuram um defeito.

## Quem pode?

1. Toda rota exige login? A que é pública é pública de propósito?
2. Existe uma `Policy`, um `Gate` ou um *middleware* conferindo o **perfil**? Ou só o botão está escondido?
3. Quando o endereço tem um número (`/ordens/7/itens/31`), alguém confere que o **filho pertence ao pai** e que o registro é **desta pessoa**?

## O que chega?

4. Existe validação no servidor, campo a campo? Ou é `$request->all()` direto no `create` / `update`?
5. O que o formulário **não** pode decidir (status, preço, dono, perfil, `ativo`) está fora das regras?
6. Número, texto e lista foram previstos? E vazio, e muito comprido, e `0`, e negativo?

## O que sai?

7. Toda saída em Blade usa `{{ }}`? Cada `{!! !!}` tem uma justificativa por escrito?
8. JavaScript monta HTML com `innerHTML` a partir de texto de usuário? Deveria ser `textContent`.
9. A resposta devolve só o necessário? (Senha, token, dados de outro cliente?)

## E se der errado?

10. Gravar em várias tabelas está numa **transação**?
11. Duas pessoas ao mesmo tempo (estoque, status) podem estragar o dado? Há `lockForUpdate`?
12. O erro aparece para o usuário de forma útil? Ou a tela só "não faz nada"?
13. Uma sessão que expirou, um e-mail que falhou, um arquivo que não é imagem: o que acontece?

## Funciona fora da sua máquina?

14. Caminhos, endereços e portas estão fixos no código? Funciona numa subpasta, em outro domínio, em outro sistema operacional?
15. Segredos, e-mails e senhas estão no código ou no `.env`?
16. O que foi pedido é o que foi entregue? Tem código sobrando que ninguém pediu?

## Prova

17. Existe um teste que **falha** quando o defeito volta? (Quebre o código de propósito e confira.)
18. `composer verificar` passa?
