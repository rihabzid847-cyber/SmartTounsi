<?php
include_once(__DIR__ . "/../config/database.php");
include_once(__DIR__ . "/../model/message.php");

function getAllMessages($cnx, $destinataire_id) {
    $stmt = $cnx->prepare("
        SELECT m.*, u.nom, u.prenom, u.role as exp_role
        FROM messages m
        JOIN users u ON m.expediteur = u.id
        WHERE m.destinataire = :uid
        ORDER BY m.created_at DESC
    ");
    $stmt->execute(['uid' => $destinataire_id]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $list = [];
    foreach ($rows as $row) {
        $msg               = new Message($row['expediteur'], $row['destinataire'], $row['message']);
        $msg->id           = $row['id'];
        $msg->reponse      = $row['reponse'];
        $msg->message      = $row['message'];
        $msg->date_message = $row['created_at'];
        $msg->lu           = $row['lu'];
        $msg->nom          = $row['nom'];
        $msg->prenom       = $row['prenom'];
        $msg->exp_role     = $row['exp_role'];
        $list[] = $msg;
    }
    return $list;
}

function getConversation($cnx, $user1_id, $user2_id) {
    $stmt = $cnx->prepare("
        SELECT m.*,
               u_exp.nom  as exp_nom,  u_exp.prenom as exp_prenom,
               u_dest.nom as dest_nom, u_dest.prenom as dest_prenom
        FROM messages m
        JOIN users u_exp  ON m.expediteur   = u_exp.id
        JOIN users u_dest ON m.destinataire = u_dest.id
        WHERE (m.expediteur = :u1  AND m.destinataire = :u2)
           OR (m.expediteur = :u2b AND m.destinataire = :u1b)
        ORDER BY m.created_at ASC
    ");
    $stmt->execute(['u1'=>$user1_id,'u2'=>$user2_id,'u2b'=>$user2_id,'u1b'=>$user1_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


function getProfsByClassId($cnx, $class_id) {
    $stmt = $cnx->prepare("
        SELECT DISTINCT u.id, u.nom, u.prenom,
               COALESCE(m.nom, 'Enseignant') as matiere_nom
        FROM users u
        LEFT JOIN matieres m ON u.matiere_id = m.id
        WHERE u.role = 'enseignant'
          AND (m.class_id = :cid OR u.matiere_id IS NULL)
        ORDER BY u.nom ASC
    ");
    $stmt->execute(['cid' => $class_id]);
    $profs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($profs)) {
        $stmt2 = $cnx->query("
            SELECT u.id, u.nom, u.prenom,
                   COALESCE(m.nom,'Enseignant') as matiere_nom
            FROM users u
            LEFT JOIN matieres m ON u.matiere_id = m.id
            WHERE u.role = 'enseignant'
            ORDER BY u.nom ASC
        ");
        $profs = $stmt2->fetchAll(PDO::FETCH_ASSOC);
    }
    return $profs;
}

function countMessagesNonLus($cnx, $user_id) {
    $stmt = $cnx->prepare("SELECT COUNT(*) FROM messages WHERE destinataire = ? AND lu = 0");
    $stmt->execute([$user_id]);
    return $stmt->fetchColumn();
}

function marquerLus($cnx, $expediteur_id, $destinataire_id) {
    $cnx->prepare("UPDATE messages SET lu = 1 WHERE expediteur = ? AND destinataire = ?")
        ->execute([$expediteur_id, $destinataire_id]);
}
?>