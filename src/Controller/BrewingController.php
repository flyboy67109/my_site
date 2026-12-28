<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
//use Symfony\Component\HttpFoundation\Request;
use App\Entity\Posts;
use App\Entity\Sections;
use App\Entity\Config;
use App\Service\GalleryService;
use Doctrine\Persistence\ManagerRegistry;

class BrewingController extends AbstractController
{
    private $doctrine;

    /**
     * @param ManagerRegistry $doctrine
     */
    public function __construct(ManagerRegistry $doctrine)
    {
        $this->doctrine = $doctrine;
    }

    /**
     * @return Response
     */
    #[Route(path: '/brewing', name: 'brewing')]
    public function index()
    {
        // maintenance flag. set to true to display maintenance page
        $config = $this->doctrine->getRepository(Config::class)->findOneBy(array());
        $maintenance = $config->getMaintenance();
        if ($maintenance) {
            return self::render('default/index.html.twig', ['route' => 'homepage']);
        }

        // gallery service
        $gallery = new GalleryService($this->doctrine->getManager());

        // replace this example code with whatever you need
        return $this->render('brewing/index.html.twig', [
            'base_dir' => realpath($this->getParameter('kernel.project_dir')).DIRECTORY_SEPARATOR,
            'filter'=>'brewing',
            'page'  =>  1,
            'route' =>  'brewing',
            'last_post'  =>  $gallery->lastpostAction('brewing')
        ]);
    }

    /**
     * @param null $post
     * @return \Symfony\Component\HttpFoundation\Response
     */
    #[Route(path: '/brewing/post/{post}', name: 'brewing/post')]
    public function postAction($post=null)
    {
        // maintenance flag. set to true to display maintenance page
        $config = $this->doctrine->getRepository(Config::class)->findOneBy(array());
        $maintenance = $config->getMaintenance();
        if ($maintenance) {
            return self::render('default/index.html.twig', ['route' => 'homepage']);
        }

        $em = $this->doctrine->getRepository(Posts::class );

        if (is_null($post)){
            $result = [];
        }elseif (is_numeric($post)) {
            //get the post by postId
            $result = $em->find($post);
            //see if slug is available and 301 redirect if found
            if (!empty($result->getSlug())){
                return $this->redirectToRoute("brewing/post",["post"=>$result->getSlug()],301);
            }
        }else{
            //get the post by the slug
            $result = $em->findOneBy(array('slug'=>$post));
        }

        $sections = $this->getSections();

        if (is_array($result)){
            $log = [
                'path'  =>  "brewing"
            ];
        }elseif(!is_null($result)){
            $post_id = $result->getId();

            $nextPost = $this->getNextPost($post_id,$em);
            $prevPost = $this->getPreviousPost($post_id,$em);

            if(!is_null($result)) {
                $log = [
                    'id' => $result->getId(),
                    'title' =>  $result->getTitle(),
                    'log' => $result->getLog(),
                    'postDate' => $result->getPostDate(),
                    'section' => $sections[$result->getSectionId()],
                    'buildHours' => $result->getBuildHours(),
                    'nextPost'  =>$nextPost,
                    'prevPost'  =>$prevPost,
                    'path'  =>  "brewing/post"
                ];
            }else{
                $log = [
                    'id' => "",
                    'title' =>  "",
                    'log' => "",
                    'postDate' => "",
                    'section' => "",
                    'buildHours' => "",
                    'nextPost'  =>$nextPost,
                    'prevPost'  =>$prevPost,
                    'path'  =>  "brewing/post"
                ];
            }
        }else{
            return $this->redirectToRoute("brewing/post");
        }

        if (is_null($post)){
            return $this->render('postlist.html.twig', array('log'=>$log,'filter'=>'brewing','route'=>'brewing'));
        }else{
            return $this->render('brewing/post.html.twig', array('log'=>$log,'route'=>'brewing'));
        }

    }

    /**
     * @return array
     */
    private function getSections()
    {
        //get the section names
        $sections = $this->doctrine->getRepository(Sections::class)->findAll();
        //put section results into an array
        $section_array = [];
        foreach ($sections AS $section){
            $section_array[$section->getId()] = $section->getTitle();
        }

        return $section_array;
    }

    /**
     * @param $postId
     * @param $em
     * @return mixed
     */
    private function getPreviousPost($postId, $em)
    {
        $qb = $em->createQueryBuilder('u')
            ->where('u.id < :postId')
            ->setParameter(':postId',$postId)
            ->andWhere('u.sectionId IN (:filter)')
            ->setParameter(':filter',array(16))
            ->orderBy('u.postDate',\SortDirection::Descending)
            ->setFirstResult(0)
            ->setMaxResults(1);

        $result = $qb->getQuery()->getOneOrNullResult();

        return $result;
    }

    /**
     * @param $postId
     * @param $em
     * @return mixed
     */
    private function getNextPost($postId, $em)
    {
        $qb = $em->createQueryBuilder('u')
//            ->select('u.id')
            ->where('u.id > :postId')
            ->setParameter(':postId',$postId)
            ->andWhere('u.sectionId IN (:filter)')
            ->setParameter(':filter',array(16))
            ->orderBy('u.postDate','ASC')
            ->setFirstResult(0)
            ->setMaxResults(1);

        $result = $qb->getQuery()->getOneOrNullResult();

        return $result;
    }
}
