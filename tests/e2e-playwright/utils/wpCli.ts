import { execFileSync } from 'child_process';

/** Run PHP as the administrator in the WordPress of wp-env, and give back what it returns. */
export function wp<T = void>(php: string): T {
  const out = execFileSync(
    'pnpm',
    ['exec', 'wp-env', 'run', 'tests-cli', '--', 'wp', '--user=admin', 'eval', `echo '<<<' . wp_json_encode( ( static function () { ${php} } )() ) . '>>>';`],
    { encoding: 'utf8', stdio: ['ignore', 'pipe', 'pipe'] },
  );

  return JSON.parse(out.match(/<<<([\s\S]*)>>>/)?.[1] ?? 'null') as T;
}

/** A value as PHP code. Base64, so no quote of it can end the code around it. */
export const php = (value: unknown) =>
  `json_decode( base64_decode( '${Buffer.from(JSON.stringify(value)).toString('base64')}' ), true )`;

export type DocSeed = {
  title: string;
  status?: 'publish' | 'draft' | 'private';
  content?: string;
  order?: number;
  children?: DocSeed[];
};

export type SeededDoc = { id: number; link: string };

/**
 * Make docs with what is below them, in one call, and give them back by title.
 *
 * A spec that adds a published doc at the top changes the number of pages the
 * pagination spec counts at the same moment. Put it below another one instead,
 * or leave it a draft.
 */
export function seedDocs(docs: DocSeed[], parent = 0): Record<string, SeededDoc> {
  return wp(`
    $made = [];
    $add  = static function ( $docs, $parent ) use ( &$add, &$made ) {
      foreach ( $docs as $place => $doc ) {
        $id = wp_insert_post( [
          'post_type'    => 'docs',
          'post_title'   => $doc['title'],
          'post_status'  => $doc['status'] ?? 'publish',
          'post_content' => $doc['content'] ?? '',
          'post_parent'  => $parent,
          'menu_order'   => $doc['order'] ?? $place,
        ] );
        $made[ $doc['title'] ] = [ 'id' => $id, 'link' => get_permalink( $id ) ];
        $add( $doc['children'] ?? [], $id );
      }
    };
    $add( ${php(docs)}, ${parent} );
    return $made;`);
}

/** Delete docs for good, with everything below them. */
export function deleteDocs(ids: number[]) {
  wp(`
    foreach ( ${php(ids)} as $id ) {
      foreach ( array_merge( wedocs_get_doc_descendant_ids( $id ), [ $id ] ) as $one ) {
        wp_delete_post( $one, true );
      }
    }`);
}

/** The titles right below a doc, in the order the database has them. */
export function storedOrder(parent: number): string[] {
  return wp(`return wp_list_pluck( get_posts( [ 'post_type' => 'docs', 'post_parent' => ${parent}, 'post_status' => 'any', 'numberposts' => -1, 'orderby' => 'menu_order', 'order' => 'ASC' ] ), 'post_title' );`);
}

/** A user with this login, password and role. The one that is there is brought back to them. */
export function createUser(login: string, password: string, role: string) {
  wp(`
    $user = get_user_by( 'login', ${php(login)} );
    $id   = $user ? $user->ID : wp_create_user( ${php(login)}, ${php(password)}, ${php(`${login}@example.com`)} );
    wp_update_user( [ 'ID' => $id, 'role' => ${php(role)} ] );
    if ( ! wp_check_password( ${php(password)}, get_userdata( $id )->user_pass, $id ) ) {
      wp_set_password( ${php(password)}, $id );
    }`);
}
