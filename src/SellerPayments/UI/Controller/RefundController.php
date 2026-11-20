<?php

namespace App\SellerPayments\UI\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use App\SellerPayments\Application\UseCase\RecordRefundByApi;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use App\Users\Domain\Entity\User;
use App\SellerPayments\Application\DTO\RefundDTO;
use App\SellerPayments\Application\DTO\RefundAmountDTO;
use Symfony\Component\HttpFoundation\Request;
use Throwable;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use App\SellerPayments\Application\UseCase\FindAllNewRefundRequests;
use App\SellerPayments\Application\UseCase\FindRefundById;
use App\SellerPayments\Application\UseCase\SetRefundCancelled;
use App\SellerPayments\Application\UseCase\SetRefund;
use App\SellerPayments\Application\DTO\ClaimMessageDTO;
use App\SellerPayments\Application\UseCase\RecordAdminClaimMessage;
use App\Payments\Application\UseCase\ExecuteStripeRefund;
use App\SellerPayments\Application\UseCase\FindAllRefundConfirmed;
use App\SellerPayments\Application\UseCase\FindAllRefundCancelled;
use App\SellerPayments\Application\UseCase\SetRefundStatusCreated;




final class RefundController extends AbstractController
{
    public function __construct(
       
        private Security $security,
        private SetRefundCancelled $setRefundCancelled,
        private SetRefund $setRefund,
        private RecordAdminClaimMessage $recordAdminClaimMessage,   
        private ValidatorInterface $validator,   
        private LoggerInterface $logger,
        private RecordRefundByApi $recordRefundByApi,
        private ExecuteStripeRefund $executeStripeRefund,
        private SetRefundStatusCreated $setRefundStatusCreated,
       
    ){}

    public function record(Request $request): Response
    {
       
        $user = $this->security->getUser();

        if (!$user instanceof User) {
            return new JsonResponse(['error' => 'Utilisateur non authentifié'], 401);
        }  

        // Récupération des données JSON à partir de la requête
        $data = json_decode($request->getContent(), true);

        if (!is_array($data)) {
            return new JsonResponse([
                'error' => 'Données JSON invalides.'
            ], 400);
        }
 
        // Création du DTO à partir des données reçues
        $dto = new RefundDTO();
            $dto->sellerPaymentId = isset($data['sellerPaymentId']) //isset vérifie la présence d'une valeur non nulle
            ? (int) $data['sellerPaymentId'] //Pour transformer le sellerPaymentId en int
            : null;
            $dto->claimId = isset($data['claimId']) ? (int) $data[('claimId')] :null;
            $dto->reason = $data['reason'] ?? null;
            $dto->amount = $data['amount'] ?? null;
            $dto->type = $data['type'] ?? null;

        

        //Validation
        $errors = $this->validator->validate($dto);
        if (count($errors) > 0) {
            $messages = [];

            foreach ($errors as $error) {
                $messages[] = $error->getMessage();
            }

            return new JsonResponse(['errors' => $messages], 400);
        }

        //Délégation au useCase
        try {
         
            $refund = $this->recordRefundByApi->execute($dto, $user);

                    /////email içi////////

            return new JsonResponse(['success' => 'Demande de remboursement enregistrée avec succès.'], 200);

        } catch (\InvalidArgumentException $e) {
            // Erreurs métier (ex: message de contact déjà enregistré)
            return new JsonResponse(['error' => $e->getMessage()], 400);
        } catch (NotFoundHttpException $e) {
            return new JsonResponse(['error' => $e->getMessage()], 404);

        } catch (AccessDeniedException $e) {
            return new JsonResponse(['error' => $e->getMessage()], 403);

        } catch (Throwable $e) {
            //Erreurs serveur
           
            $this->logger->error('Erreur en recevant la demande remboursement : ' . $e->getMessage(), [
                'exception' => $e,
                'trace' => $e->getTraceAsString()
            ]);
            return new JsonResponse(['error' => 'Erreur interne serveur.'], 500);
            }       
    }

    public function findAllNewRefundRequests(FindAllNewRefundRequests $findAllNewRefundRequests): Response
    {
        $refunds = $findAllNewRefundRequests->execute();

        if(!$refunds){
            $this->addFlash(type: 'error', message: "Il n'y a pas de demande de remboursement11"); 
            return $this->redirectToRoute('books.not.verified');  
        }

        return $this->render('@SellerPayments/allNewRefundRequests.html.twig', ['refunds' => $refunds]);
    }

    public function findAllRefundConfirmed(FindAllRefundConfirmed $findAllRefundConfirmed): Response
    {
        $refunds = $findAllRefundConfirmed->execute();

        if(!$refunds){
            $this->addFlash(type: 'error', message: "Il n'y a pas de demande de remboursement22"); 
            return $this->redirectToRoute('books.not.verified');  
        }

        return $this->render('@SellerPayments/allRefundConfirmed.html.twig', ['refunds' => $refunds]);
    }

    public function findAllRefundCancelled(FindAllRefundCancelled $findAllRefundCancelled): Response
    {
        $refunds = $findAllRefundCancelled->execute();

        if(!$refunds){
            $this->addFlash(type: 'error', message: "Il n'y a pas de demande de remboursement33"); 
            return $this->redirectToRoute('books.not.verified');  
        }

        return $this->render('@SellerPayments/allRefundCancelled.html.twig', ['refunds' => $refunds]);
    }

    public function details(FindRefundById $findRefundById, int $id): Response
    {
        

        $refund = $findRefundById->execute($id);

        if(!$refund){
             $this->addFlash(type: 'error', message: "Il n'y a pas de demande de remboursement44"); 
            return $this->redirectToRoute('books.not.verified');  
        }

         return $this->render('@SellerPayments/refundRequestDetails.html.twig', ['refund' => $refund]);
    }

   


//Confirmation 
    public function confirmRefundAndSendMessage(Request $request, int $id): Response
    {
        if (!$this->isCsrfTokenValid(
            'accept_refund_' . $id,
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        $dto = new ClaimMessageDTO();
        $dto->message = $request->request->get('messageRefund');

        $dtoRefundAmount = new RefundAmountDTO();
        $dtoRefundAmount->sellerRefundAmount = (int) $request->request->get('sellerAmount'); //conversion en int (string venant de l'api)
        $dtoRefundAmount->contributionPlatform = (int) $request->request->get('contributionPlatform');

        $action = $request->request->get('actionRefund');

       if ($action === 'confirm') {

            try {
                // 1. Confirmation administrative
                $this->setRefund->execute($dto, $dtoRefundAmount, $id);

                // 2. Exécution immédiate du remboursement Stripe
                $this->executeStripeRefund->execute($id);

                $this->addFlash(
                    'success',
                    'Remboursement confirmé et exécuté avec succès.'
                );

            } catch (\Throwable $e) {

                $this->logger->critical('ECHEC REMBOURSEMENT STRIPE', [
                    'refundId' => $id,
                    'message' => $e->getMessage(),
                    'class' => get_class($e),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'trace' => $e->getTraceAsString(),
                ]);

                

                $this->addFlash(
                    'error',
                    'Le remboursement a été confirmé, mais son exécution Stripe a rencontré une erreur. Vérifiez son statut avant toute nouvelle tentative.'
                );
            }

            return $this->redirectToRoute('refund.details', ['id' => $id]);
        

        } elseif ($action === 'messageRefund') {

            $this->recordAdminClaimMessage->execute($dto, $id);

            $this->addFlash('success', 'Message envoyé.');

            return $this->redirectToRoute('refund.details', ['id' => $id]);
        }

        $this->addFlash('error', 'Action non reconnue.');

        return $this->redirectToRoute('refund.details', ['id' => $id]);
    }


//Annulation
    public function cancelRefundAndSendMessage (Request $request, int $id): Response
    {
        //Protection CSRF (Cross Site)
        if (!$this->isCsrfTokenValid(
            'cancel_refund_' . $id,
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        $dto = new ClaimMessageDTO();
        $dto->message = $request->request->get('message');

        $action = $request->request->get('action');
        
        if($action === 'reject'){   

            $this->setRefundCancelled->execute($dto,$id);
            
            $this->addFlash('success', 'Demande de remboursement refusée');
                
            return $this->redirectToRoute('refund.details', ['id' => $id]);

        } elseif ($action === 'message'){

            $this->recordAdminClaimMessage->execute($dto,$id);

            $this->addFlash('success', 'Message envoyé');
                
            return $this->redirectToRoute('refund.details', ['id' => $id]);

        }
        $this->addFlash('error', 'Action non reconnue.');

        return $this->redirectToRoute('refund.details', ['id' => $id]);
       
    }

//Rappel
    public function refundReminder(Request $request,int $id): Response
    {
        //Protection CSRF (Cross Site)
        if (!$this->isCsrfTokenValid(
            'refund_reminder_' . $id,
            $request->request->get('_token')
        )) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        $this->setRefundStatusCreated->execute($id);

        $this->addFlash('success', 'Demande de remboursement rappelée');

        return $this->redirectToRoute('refund.AllConfirmed');            
        
    }

   
}
